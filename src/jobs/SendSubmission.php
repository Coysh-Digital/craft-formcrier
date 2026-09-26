<?php

namespace formcrier\craft\jobs;

use Craft;
use craft\helpers\Queue;
use craft\queue\BaseJob;
use formcrier\craft\api\Client;
use formcrier\craft\Formcrier;
use formcrier\craft\services\Sends;

/**
 * Sends one submission to Formcrier. On a timeout, rate limit or server error it
 * queues itself again with backoff (1m, 5m, 30m, 2h, 6h). The UUID is the
 * Idempotency-Key, so a retry never alerts twice.
 */
class SendSubmission extends BaseJob
{
    public int $sendId = 0;

    public string $uuid = '';

    /** @var array<string, mixed> */
    public array $payload = [];

    public int $attempt = 1;

    public function execute($queue): void
    {
        $plugin = Formcrier::getInstance();

        if (!$plugin->formSync->shouldSend((string) ($this->payload['form']['external_ref'] ?? ''))) {
            $plugin->sends->update($this->sendId, 'skipped', $this->attempt - 1, Craft::t('formcrier', 'The form is switched off in Formcrier.'));

            return;
        }

        $response = (new Client())->submit($this->payload, $this->uuid);
        $outcome = Sends::outcome($response, $this->attempt);

        if ($outcome === 'retry') {
            $plugin->sends->update($this->sendId, 'retrying', $this->attempt, $response->message());
            Queue::push(new self([
                'sendId' => $this->sendId,
                'uuid' => $this->uuid,
                'payload' => $this->payload,
                'attempt' => $this->attempt + 1,
            ]), null, Sends::BACKOFF[$this->attempt - 1]);

            return;
        }

        if ($response->blocksSending()) {
            $plugin->connection->block($response);
        }

        $plugin->sends->update($this->sendId, $outcome, $this->attempt, $outcome === 'sent' ? null : $response->message());

        if ($outcome === 'failed') {
            Craft::warning("Formcrier didn't accept a submission: {$response->message()}", 'formcrier');
        }
    }

    protected function defaultDescription(): ?string
    {
        return Craft::t('formcrier', 'Sending a form submission to Formcrier');
    }
}
