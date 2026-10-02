<?php

namespace formcrier\craft\api;

/**
 * What came back from the Formcrier API, or why nothing did.
 */
final class Response
{
    /**
     * @param int $status HTTP status, or 0 when the request never completed.
     * @param array<string, mixed> $body The decoded JSON body.
     * @param string|null $transportError A timeout or connection error.
     */
    public function __construct(
        public readonly int $status,
        public readonly array $body = [],
        public readonly ?string $transportError = null,
    ) {
    }

    public function ok(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    /** Worth trying again later: no answer, rate limited or a server error. */
    public function retryable(): bool
    {
        return $this->status === 0 || $this->status === 429 || $this->status >= 500;
    }

    /** Formcrier refused the key, or the plan doesn't allow it. (No key at all isn't a refusal.) */
    public function blocksSending(): bool
    {
        return ($this->status === 401 && $this->errorCode() !== 'no_key') || ($this->status === 403 && $this->errorCode() === 'plan_upgrade_required');
    }

    public function errorCode(): string
    {
        if ($this->transportError !== null) {
            return 'unreachable';
        }

        return is_string($this->body['error'] ?? null) ? $this->body['error'] : ($this->ok() ? '' : 'http_' . $this->status);
    }

    public function message(): string
    {
        if ($this->transportError !== null) {
            return $this->transportError;
        }

        return is_string($this->body['message'] ?? null) ? $this->body['message'] : 'HTTP ' . $this->status;
    }
}
