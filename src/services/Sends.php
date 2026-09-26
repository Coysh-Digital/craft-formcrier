<?php

namespace formcrier\craft\services;

use Craft;
use craft\base\Component;
use craft\helpers\Db;
use craft\helpers\Queue;
use craft\helpers\StringHelper;
use craft\web\Request;
use formcrier\craft\api\Response;
use formcrier\craft\Formcrier;
use formcrier\craft\jobs\SendSubmission;
use formcrier\craft\records\SendRecord;
use formcrier\craft\support\Capture;

/**
 * Queues submissions for Formcrier and keeps the list of recent sends.
 */
class Sends extends Component
{
    /** Seconds to wait before each retry. */
    public const BACKOFF = [60, 300, 1800, 7200, 21600];

    /**
     * Queues a submission from Formie or Freeform. Returns false when it isn't sent
     * (no key, sending stopped, or the form is switched off in Formcrier).
     */
    public function push(Capture $capture): bool
    {
        $plugin = Formcrier::getInstance();
        if ($plugin->getSettings()->getApiKey() === '') {
            return false;
        }

        $blocked = $plugin->connection->blocked();
        if ($blocked !== null) {
            $this->record($capture, 'failed', 0, $blocked['message']);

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
            $capture->ip ??= $request->getUserIP();
            $capture->userAgent ??= $request->getUserAgent();
        }

        $site = $plugin->connection->site();
        $record = $this->record($capture, 'queued');

        Queue::push(new SendSubmission([
            'sendId' => $record->id,
            'uuid' => $record->uuid,
            'payload' => $capture->payload($site !== null ? (string) $site['id'] : $plugin->getSettings()->siteId),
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

    private function record(Capture $capture, string $status, int $attempts = 0, ?string $error = null): SendRecord
    {
        $record = new SendRecord();
        $record->uuid = StringHelper::UUID();
        $record->plugin = $capture->plugin;
        $record->formRef = mb_substr($capture->ref, 0, 190);
        $record->formName = mb_substr($capture->name, 0, 190);
        $record->status = $status;
        $record->attempts = $attempts;
        $record->error = $error !== null ? mb_substr($error, 0, 190) : null;
        $record->save(false);

        return $record;
    }
}
