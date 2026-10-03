<?php

namespace formcrier\craft\models;

use Craft;
use craft\base\Model;
use craft\helpers\App;
use craft\helpers\StringHelper;

/**
 * The plugin's settings. The key is best set as an environment variable
 * (`$FORMCRIER_API_KEY`), so it stays out of project config. Any setting can be
 * overridden in config/formcrier.php.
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

    /**
     * Plain HTML forms that may post to actions/formcrier/submit, each with a
     * `handle` (used in formcrier[form] and the ref custom-{handle}) and a `name`.
     *
     * @var array<array-key, array{handle?: string, name?: string}>
     */
    public array $forms = [];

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

    /**
     * The custom forms, tidied: handles slugified, blanks dropped, duplicates removed.
     *
     * @return list<array{handle: string, name: string}>
     */
    public function getForms(): array
    {
        $forms = [];
        foreach ($this->forms as $form) {
            $handle = self::slug((string) ($form['handle'] ?? ''));
            if ($handle === '' || isset($forms[$handle])) {
                continue;
            }
            $name = trim((string) ($form['name'] ?? ''));
            $forms[$handle] = ['handle' => $handle, 'name' => $name !== '' ? $name : $handle];
        }

        return array_values($forms);
    }

    /**
     * @return array{handle: string, name: string}|null
     */
    public function getForm(string $handle): ?array
    {
        $handle = self::slug($handle);
        foreach ($this->getForms() as $form) {
            if ($form['handle'] === $handle) {
                return $form;
            }
        }

        return null;
    }

    public function setAttributes($values, $safeOnly = true): void
    {
        // The settings form posts the editable table as rows keyed by index, or an empty string when cleared.
        if (isset($values['forms']) && !is_array($values['forms'])) {
            $values['forms'] = [];
        }

        parent::setAttributes($values, $safeOnly);
    }

    protected function defineRules(): array
    {
        return [
            [['apiKey', 'apiUrl', 'siteId'], 'string'],
            ['siteId', 'string', 'max' => 64],
            ['apiUrl', 'url', 'defaultScheme' => 'https', 'when' => fn() => $this->apiUrl !== '' && !str_starts_with($this->apiUrl, '$')],
            ['forms', 'validateForms'],
        ];
    }

    public function validateForms(string $attribute): void
    {
        $seen = [];
        foreach ($this->forms as $form) {
            $handle = self::slug((string) ($form['handle'] ?? ''));
            if ($handle === '') {
                $this->addError($attribute, Craft::t('formcrier', 'Each custom form needs a handle.'));

                return;
            }
            if (isset($seen[$handle])) {
                $this->addError($attribute, Craft::t('formcrier', 'The handle “{handle}” is used twice.', ['handle' => $handle]));

                return;
            }
            $seen[$handle] = true;
        }
    }

    private static function slug(string $handle): string
    {
        return mb_substr(trim(StringHelper::toKebabCase(trim($handle)), '-'), 0, 100);
    }
}
