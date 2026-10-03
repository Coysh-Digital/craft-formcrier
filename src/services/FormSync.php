<?php

namespace formcrier\craft\services;

use Craft;
use craft\base\Component;
use craft\helpers\Queue;
use formcrier\craft\api\Client;
use formcrier\craft\api\Response;
use formcrier\craft\events\RegisterFormsEvent;
use formcrier\craft\Formcrier;
use formcrier\craft\integrations\ContactForm;
use formcrier\craft\integrations\Formie;
use formcrier\craft\integrations\Freeform;
use formcrier\craft\jobs\SyncForms;

/**
 * Sends every form to PUT /forms/sync so they appear in Formcrier with switches,
 * and remembers which are switched on. Runs from the queue when a form is saved,
 * from the utility, and with `php craft formcrier/forms/sync`.
 */
class FormSync extends Component
{
    /**
     * Raised before the forms are sent, with every form found so far. Add your own
     * (`ref`, `name`, `plugin`, `fields`) so they can be switched on before the first submission.
     *
     * @see RegisterFormsEvent
     */
    public const EVENT_REGISTER_FORMS = 'registerForms';

    /** Set while a sync job is queued, so saving ten forms syncs once. */
    public const QUEUED = 'formcrier.forms.queued';

    private const CACHE = 'formcrier.forms';

    private const SYNCED_AT = 'formcrier.forms.syncedAt';

    /** How long a "switched off" answer is trusted before checking again. */
    private const FRESH_FOR = 600;

    /** Queues a sync, unless one is already waiting. */
    public function queue(): void
    {
        if (Formcrier::getInstance()->getSettings()->getApiKey() === '') {
            return;
        }

        $cache = Craft::$app->getCache();
        if ($cache->get(self::QUEUED) !== false) {
            return;
        }

        $cache->set(self::QUEUED, time(), 60);
        Queue::push(new SyncForms(), null, 5);
    }

    public function run(): Response
    {
        $plugin = Formcrier::getInstance();
        $forms = $this->forms();

        $payload = [
            'source' => 'craft',
            'forms' => array_slice(array_map(fn(array $f) => [
                'external_ref' => mb_substr($f['ref'], 0, 190),
                'name' => mb_substr($f['name'] !== '' ? $f['name'] : $f['ref'], 0, 190),
                'plugin' => $f['plugin'],
                'fields' => array_slice($f['fields'], 0, 200),
            ], $forms), 0, 200),
        ];

        $site = $plugin->connection->site();
        if ($site !== null) {
            $payload['site'] = $site['id'];
        }

        if ($payload['forms'] === []) {
            $this->remember([]);

            return new Response(200, ['forms' => []]);
        }

        $response = (new Client())->syncForms($payload);

        if ($response->ok() && is_array($response->body['forms'] ?? null)) {
            $known = [];
            foreach ($response->body['forms'] as $form) {
                $known[(string) $form['external_ref']] = ['id' => (string) $form['id'], 'name' => (string) $form['name'], 'enabled' => (bool) $form['enabled']];
            }
            $this->remember($known);
        } elseif ($response->blocksSending()) {
            $plugin->connection->block($response);
        }

        return $response;
    }

    /**
     * Every form on the site: Formie's, Freeform's, the Contact Form plugin's, the
     * custom forms in the settings, and any added by `EVENT_REGISTER_FORMS`.
     *
     * @return list<array{ref: string, name: string, plugin: string, fields: list<array{key: string, label: string, type: string}>}>
     */
    public function forms(): array
    {
        $forms = array_merge(Formie::forms(), Freeform::forms(), ContactForm::forms());

        foreach (Formcrier::getInstance()->getSettings()->getForms() as $form) {
            $forms[] = ['ref' => 'custom-' . $form['handle'], 'name' => $form['name'], 'plugin' => 'custom', 'fields' => []];
        }

        $event = new RegisterFormsEvent(['forms' => $forms]);
        $this->trigger(self::EVENT_REGISTER_FORMS, $event);

        return $event->forms;
    }

    /**
     * Formcrier's forms by ref.
     *
     * @return array<string, array{id: string, name: string, enabled: bool}>
     */
    public function known(): array
    {
        $known = Craft::$app->getCache()->get(Connection::cacheKey(self::CACHE));

        return is_array($known) ? $known : [];
    }

    /**
     * Whether a form's submissions are sent, from what we last heard. Forms
     * Formcrier hasn't seen yet are, and Formcrier decides.
     */
    public function isEnabled(string $ref): bool
    {
        $known = $this->known();

        return !isset($known[$ref]) || $known[$ref]['enabled'];
    }

    /**
     * Switches a form on or off in Formcrier, and remembers the answer.
     */
    public function setEnabled(string $ref, bool $enabled): Response
    {
        $known = $this->known();
        if (!isset($known[$ref])) {
            return new Response(404, ['error' => 'not_found', 'message' => Craft::t('formcrier', 'Sync forms first.')]);
        }

        $response = (new Client())->setFormEnabled($known[$ref]['id'], $enabled);
        if ($response->ok()) {
            $known[$ref]['enabled'] = (bool) ($response->body['form']['enabled'] ?? $enabled);
            Craft::$app->getCache()->set(Connection::cacheKey(self::CACHE), $known, 0);
        }

        return $response;
    }

    /** Whether a switched-off answer is recent enough to trust. */
    public function isFresh(): bool
    {
        return time() - (int) Craft::$app->getCache()->get(Connection::cacheKey(self::SYNCED_AT)) < self::FRESH_FOR;
    }

    /**
     * Whether to send, checking with Formcrier first when a form looked switched
     * off but we haven't asked for a while. Runs in the queue job.
     */
    public function shouldSend(string $ref): bool
    {
        if ($this->isEnabled($ref)) {
            return true;
        }

        if (!$this->isFresh()) {
            $this->run();
        }

        return $this->isEnabled($ref);
    }

    /** Clears what's remembered for the current key (on uninstall). */
    public function forget(): void
    {
        $cache = Craft::$app->getCache();
        $cache->delete(Connection::cacheKey(self::CACHE));
        $cache->delete(Connection::cacheKey(self::SYNCED_AT));
        $cache->delete(self::QUEUED);
    }

    /**
     * @param array<string, array{id: string, name: string, enabled: bool}> $known
     */
    private function remember(array $known): void
    {
        $cache = Craft::$app->getCache();
        $cache->set(Connection::cacheKey(self::CACHE), $known, 0);
        $cache->set(Connection::cacheKey(self::SYNCED_AT), time(), 0);
    }
}
