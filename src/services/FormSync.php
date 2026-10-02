<?php

namespace formcrier\craft\services;

use Craft;
use craft\base\Component;
use formcrier\craft\api\Client;
use formcrier\craft\api\Response;
use formcrier\craft\Formcrier;
use formcrier\craft\integrations\Formie;
use formcrier\craft\integrations\Freeform;

/**
 * Sends every Formie and Freeform form to PUT /forms/sync so they appear in
 * Formcrier with switches, and remembers which are switched on. Runs when a
 * form is saved, from the utility, and with `php craft formcrier/forms/sync`.
 */
class FormSync extends Component
{
    private const CACHE = 'formcrier.forms';

    private const SYNCED_AT = 'formcrier.forms.syncedAt';

    /** How long a "switched off" answer is trusted before checking again. */
    private const FRESH_FOR = 600;

    public function run(): Response
    {
        $forms = array_merge(Formie::forms(), Freeform::forms());
        $plugin = Formcrier::getInstance();

        $payload = [
            'source' => 'craft',
            'forms' => array_slice(array_map(fn(array $f) => [
                'external_ref' => $f['ref'],
                'name' => $f['name'] !== '' ? $f['name'] : $f['ref'],
                'plugin' => $f['plugin'],
                'fields' => array_slice($f['fields'], 0, 200),
            ], $forms), 0, 200),
        ];

        $site = $plugin->connection->site();
        if ($site !== null) {
            $payload['site'] = $site['id'];
        }

        if ($payload['forms'] === []) {
            return new Response(200, ['forms' => []]);
        }

        $response = (new Client())->syncForms($payload);

        if ($response->ok() && is_array($response->body['forms'] ?? null)) {
            $known = [];
            foreach ($response->body['forms'] as $form) {
                $known[(string) $form['external_ref']] = ['id' => (string) $form['id'], 'name' => (string) $form['name'], 'enabled' => (bool) $form['enabled']];
            }
            Craft::$app->getCache()->set(self::CACHE, $known, 0);
            Craft::$app->getCache()->set(self::SYNCED_AT, time(), 0);
        } elseif ($response->blocksSending()) {
            $plugin->connection->block($response);
        }

        return $response;
    }

    /**
     * Formcrier's forms by ref.
     *
     * @return array<string, array{id: string, name: string, enabled: bool}>
     */
    public function known(): array
    {
        $known = Craft::$app->getCache()->get(self::CACHE);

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
            Craft::$app->getCache()->set(self::CACHE, $known, 0);
        }

        return $response;
    }

    /** Whether a switched-off answer is recent enough to trust. */
    public function isFresh(): bool
    {
        return time() - (int) Craft::$app->getCache()->get(self::SYNCED_AT) < self::FRESH_FOR;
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
}
