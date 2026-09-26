<?php

namespace formcrier\craft\models;

use craft\base\Model;
use craft\helpers\App;

/**
 * The plugin's settings. The key is best set as an environment variable
 * (`$FORMCRIER_API_KEY`), so it stays out of project config.
 */
class Settings extends Model
{
    public const DEFAULT_API_URL = 'https://api.formcrier.com';

    /** The secret key (sk_live_…), or an environment variable that holds it. */
    public string $apiKey = '$FORMCRIER_API_KEY';

    /** Formcrier's API, or an environment variable. Only changed to point at staging or a local copy. */
    public string $apiUrl = '';

    /** The Formcrier site submissions go to, when the key covers more than one. */
    public string $siteId = '';

    public function getApiKey(): string
    {
        return trim((string) App::parseEnv($this->apiKey));
    }

    public function getApiUrl(): string
    {
        $url = trim((string) App::parseEnv($this->apiUrl));
        if ($url === '') {
            $url = (string) (App::env('FORMCRIER_API_URL') ?: self::DEFAULT_API_URL);
        }

        return rtrim($url, '/');
    }

    protected function defineRules(): array
    {
        return [
            [['apiKey', 'apiUrl', 'siteId'], 'string'],
        ];
    }
}
