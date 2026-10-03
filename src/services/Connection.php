<?php

namespace formcrier\craft\services;

use Craft;
use craft\base\Component;
use formcrier\craft\api\Client;
use formcrier\craft\api\Response;
use formcrier\craft\Formcrier;

/**
 * Which workspace and site the key belongs to (GET /me, cached for ten minutes),
 * and whether sending has stopped because the key or plan doesn't allow it. Both
 * are remembered per key, so a new key in .env is used straight away.
 */
class Connection extends Component
{
    private const CACHE = 'formcrier.me';

    private const BLOCKED = 'formcrier.blocked';

    /**
     * @return array<string, mixed> `ok`, plus the /me answer or `error` and `message`.
     */
    public function get(bool $refresh = false): array
    {
        $cache = Craft::$app->getCache();
        $cached = $cache->get(self::cacheKey(self::CACHE));
        if (!$refresh && is_array($cached)) {
            return $cached;
        }

        $response = (new Client())->me();
        $result = $response->ok()
            ? ['ok' => true] + $response->body
            : ['ok' => false, 'error' => $response->errorCode(), 'message' => $response->message()];

        if ($response->ok()) {
            $cache->delete(self::cacheKey(self::BLOCKED));
        } elseif ($response->blocksSending()) {
            $this->block($response);
        }

        $cache->set(self::cacheKey(self::CACHE), $result, $response->ok() || $response->blocksSending() ? 600 : 60);

        return $result;
    }

    public function forget(): void
    {
        Craft::$app->getCache()->delete(self::cacheKey(self::CACHE));
        Craft::$app->getCache()->delete(self::cacheKey(self::BLOCKED));
    }

    /**
     * The Formcrier site this Craft install sends to: the one in the settings,
     * else the one matching the given host (or the primary site's), else the only one.
     *
     * @param string|null $host The host the form was submitted on, when known.
     * @return array<string, mixed>|null
     */
    public function site(?string $host = null): ?array
    {
        $sites = $this->get()['sites'] ?? [];
        if (!is_array($sites) || $sites === []) {
            return null;
        }

        $chosen = Formcrier::getInstance()->getSettings()->siteId;
        foreach ($sites as $site) {
            if ($chosen !== '' && ($site['id'] ?? '') === $chosen) {
                return $site;
            }
        }

        $hosts = array_filter([
            $this->normaliseHost((string) $host),
            $this->normaliseHost((string) parse_url((string) Craft::$app->getSites()->getPrimarySite()->getBaseUrl(), PHP_URL_HOST)),
        ]);
        foreach ($hosts as $wanted) {
            foreach ($sites as $site) {
                if ($this->normaliseHost((string) ($site['domain'] ?? '')) === $wanted) {
                    return $site;
                }
            }
        }

        return count($sites) === 1 ? $sites[0] : null;
    }

    /**
     * @return array{error: string, message: string}|null
     */
    public function blocked(): ?array
    {
        $blocked = Craft::$app->getCache()->get(self::cacheKey(self::BLOCKED));

        return is_array($blocked) ? $blocked : null;
    }

    public function block(Response $response): void
    {
        // Checked again within a day, in case the plan changed without the settings being saved.
        Craft::$app->getCache()->set(self::cacheKey(self::BLOCKED), ['error' => $response->errorCode(), 'message' => $response->message()], 86400);
    }

    /** A cache key for the current secret key, which itself is never stored. */
    public static function cacheKey(string $name): string
    {
        return $name . '.' . substr(hash('sha256', Formcrier::getInstance()->getSettings()->getApiKey()), 0, 16);
    }

    private function normaliseHost(string $host): string
    {
        return (string) preg_replace('/^www\./', '', strtolower($host));
    }
}
