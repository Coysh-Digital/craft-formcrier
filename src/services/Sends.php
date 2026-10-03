<?php

namespace formcrier\craft\services;

use Craft;
use craft\base\Component;
use craft\helpers\Db;
use craft\helpers\Queue;
use craft\helpers\StringHelper;
use craft\web\Request;
use formcrier\craft\api\Response;
use formcrier\craft\events\SendEvent;
use formcrier\craft\Formcrier;
use formcrier\craft\jobs\SendSubmission;
use formcrier\craft\records\SendRecord;
use formcrier\craft\support\Capture;

/**
 * Queues submissions for Formcrier and keeps the list of recent sends.
 * `push()` is the entry point for Formie, Freeform, the Contact Form plugin,
 * the generic endpoint and any custom code.
 */
class Sends extends Component
{
    /**
     * Raised before a submission is queued, with the Capture. Change its fields,
     * ref or name, or set `isValid` to false to keep it on the site.
     *
     * @see SendEvent
     */
    public const EVENT_BEFORE_SEND = 'beforeSend';

    /** Seconds to wait before each retry. */
    public const BACKOFF = [60, 300, 1800, 7200, 21600];

    /**
     * Queues a submission. Returns false when it isn't queued: no key, cancelled by a
     * listener, already queued for the same submission, or the form is switched off
     * in Formcrier. Nothing here waits on Formcrier; the queue job does the talking.
     */
    public function push(Capture $capture): bool
    {
        $plugin = Formcrier::getInstance();
        if ($plugin->getSettings()->getApiKey() === '') {
            return false;
        }

        $event = new SendEvent(['capture' => $capture]);
        $this->trigger(self::EVENT_BEFORE_SEND, $event);
        if (!$event->isValid) {
            return false;
        }
        $capture = $event->capture;

        // Form plugins can raise their event twice for one submission (Formie does after a Stripe payment).
        if ($capture->externalId !== null && $this->exists($capture->plugin, $capture->externalId)) {
            return false;
        }

        // Forms switched off in Formcrier aren't sent, like the script. Unknown forms are: Formcrier adds them.
        // An old "off" is checked again in the queue job, in case it was switched on since.
        if (!$plugin->formSync->isEnabled($capture->ref) && $plugin->formSync->isFresh()) {
            return false;
        }

        $request = Craft::$app->getRequest();
        if ($request instanceof Request) {
            $capture->pageUrl ??= $request->getReferrer();
            $capture->userAgent ??= $request->getUserAgent();
            $capture->host ??= $request->getHostName();
        }

        $record = $this->record($capture, 'queued');

        Queue::push(new SendSubmission([
            'sendId' => $record->id,
            'uuid' => $record->uuid,
            'payload' => $capture->payload(),
            'host' => $capture->host,
        ]));

        return true;
    }

    /**
     * What to do after an attempt: "sent", "retry" or "failed".
     */
    public static function outcome(Response $response, int $attempts): string
    {
        if ($response->ok()) {
            return 'sent';
        }

        return $response->retryable() && $attempts <= count(self::BACKOFF) ? 'retry' : 'failed';
    }

    public function update(int $id, string $status, int $attempts, ?string $error = null): void
    {
        Db::update(SendRecord::TABLE, [
            'status' => $status,
            'attempts' => $attempts,
            'error' => $error !== null ? mb_substr($error, 0, 190) : null,
            'dateUpdated' => Db::prepareDateForDb(new \DateTime()),
        ], ['id' => $id]);
    }

    /**
     * @return SendRecord[]
     */
    public function recent(int $limit = 50): array
    {
        /** @var SendRecord[] $sends */
        $sends = SendRecord::find()->orderBy(['dateCreated' => SORT_DESC, 'id' => SORT_DESC])->limit($limit)->all();

        return $sends;
    }

    /** Deletes sends older than 30 days (garbage collection). */
    public function prune(): void
    {
        Db::delete(SendRecord::TABLE, ['<', 'dateCreated', Db::prepareDateForDb(new \DateTime('-30 days'))]);
    }

    private function exists(string $plugin, string $externalId): bool
    {
        return SendRecord::find()->where(['plugin' => $plugin, 'externalId' => mb_substr($externalId, 0, 64)])->exists();
    }

    private function record(Capture $capture, string $status): SendRecord
    {
        $record = new SendRecord();
        $record->uuid = StringHelper::UUID();
        $record->plugin = $capture->plugin;
        $record->externalId = $capture->externalId !== null ? mb_substr($capture->externalId, 0, 64) : null;
        $record->formRef = mb_substr($capture->ref, 0, 190);
        $record->formName = mb_substr($capture->name, 0, 190);
        $record->status = $status;
        $record->attempts = 0;
        $record->save(false);

        return $record;
    }
}
