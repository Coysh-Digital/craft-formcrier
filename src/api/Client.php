<?php

namespace formcrier\craft\api;

use Craft;
use formcrier\craft\Formcrier;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\RequestException;

/**
 * Talks to Formcrier's secret-key API (/api/v1).
 */
class Client
{
    /** GET /me: the key's workspace, plan and sites. */
    public function me(): Response
    {
        return $this->request('GET', '/me');
    }

    /**
     * POST /submissions.
     *
     * @param array<string, mixed> $payload
     * @param string $idempotencyKey The same on every retry, so a submission is never alerted twice.
     */
    public function submit(array $payload, string $idempotencyKey): Response
    {
        return $this->request('POST', '/submissions', $payload, ['Idempotency-Key' => $idempotencyKey]);
    }

    /**
     * PUT /forms/sync: registers the site's forms, and says which are switched on.
     *
     * @param array<string, mixed> $payload
     */
    public function syncForms(array $payload): Response
    {
        return $this->request('PUT', '/forms/sync', $payload);
    }

    /** PATCH /forms/{id}: switches a form's alerts on or off. */
    public function setFormEnabled(string $formId, bool $enabled): Response
    {
        return $this->request('PATCH', '/forms/' . rawurlencode($formId), ['enabled' => $enabled]);
    }

    /** POST /test: a test alert to every connected destination. */
    public function testAlert(): Response
    {
        return $this->request('POST', '/test', []);
    }

    /**
     * @param array<string, mixed>|null $body
     * @param array<string, string> $headers
     */
    private function request(string $method, string $path, ?array $body = null, array $headers = []): Response
    {
        $settings = Formcrier::getInstance()->getSettings();
        $key = $settings->getApiKey();

        if ($key === '') {
            return new Response(401, ['error' => 'no_key', 'message' => Craft::t('formcrier', 'Add your Formcrier secret key in the plugin settings.')]);
        }

        $options = [
            'timeout' => 5,
            'connect_timeout' => 5,
            'http_errors' => false,
            'headers' => array_merge([
                'Authorization' => 'Bearer ' . $key,
                'Accept' => 'application/json',
                'User-Agent' => 'Formcrier-Craft/' . Formcrier::getInstance()->getVersion() . '; ' . Craft::$app->getSites()->getPrimarySite()->getBaseUrl(),
            ], $headers),
        ];

        if ($body !== null) {
            $options['json'] = (object) $body;
        }

        try {
            $response = Craft::createGuzzleClient()->request($method, $settings->getApiUrl() . '/api/v1' . $path, $options);
        } catch (RequestException $e) {
            return new Response(0, [], $e->getMessage());
        } catch (GuzzleException $e) {
            return new Response(0, [], $e->getMessage());
        }

        $decoded = json_decode((string) $response->getBody(), true);

        return new Response($response->getStatusCode(), is_array($decoded) ? $decoded : []);
    }
}
