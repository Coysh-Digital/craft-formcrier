<?php

namespace formcrier\craft\support;

use InvalidArgumentException;

/**
 * One submission, ready to send: the form, its fields and where it came from.
 * Refs and field keys match the listener script's (formie-{handle} with
 * fields[{handle}], freeform-{handle} with the field handles), so Formcrier
 * adopts the script's form when a site moves to the plugin.
 *
 * Custom code can build one and pass it to `Formcrier::getInstance()->sends->push()`.
 */
final class Capture
{
    /** Field types Formcrier understands; everything else is sent as text. */
    public const TYPES = ['text', 'email', 'tel', 'textarea', 'select', 'checkbox', 'radio', 'number', 'date', 'url', 'file', 'hidden', 'password'];

    /** The most fields sent for one submission. */
    public const MAX_FIELDS = 200;

    /** @var list<array{key: string, label: string, type: string, value: string}> */
    public array $fields = [];

    /** The form plugin's own id for the submission, so a repeat event doesn't alert twice. */
    public ?string $externalId = null;

    public ?string $pageUrl = null;

    /** The host the form was submitted on, used to pick the Formcrier site. */
    public ?string $host = null;

    public ?string $ip = null;

    public ?string $userAgent = null;

    /**
     * @param string $plugin Where the submission came from: "formie", "freeform", "contact-form", "custom" or your own slug.
     * @param string $ref The form's reference, unique on the site, e.g. "formie-contact".
     * @param string $name The form's name.
     */
    public function __construct(
        public readonly string $plugin,
        public string $ref,
        public string $name,
    ) {
        if (!preg_match('/^[a-z0-9][a-z0-9-]{0,31}$/', $plugin)) {
            throw new InvalidArgumentException('The plugin must be a slug of up to 32 lower-case letters, digits and dashes.');
        }
    }

    /**
     * Adds a field. Empty values are left out, as the script does.
     */
    public function add(string $key, string $label, string $type, mixed $value): self
    {
        $value = self::stringify($value);
        if ($key === '' || $value === '' || count($this->fields) >= self::MAX_FIELDS) {
            return $this;
        }

        $this->fields[] = [
            'key' => mb_substr($key, 0, 120),
            'label' => self::cleanLabel($label),
            'type' => self::type($type),
            'value' => $value,
        ];

        return $this;
    }

    /**
     * Formcrier's type for a field class or type name, e.g. "verbb\formie\fields\Email",
     * "phone" or Freeform's "multiple-select".
     */
    public static function type(string $type): string
    {
        $type = strtolower((string) preg_replace('/^.*\\\\/', '', $type));
        $type = str_replace(['-', '_'], '', $type);
        $type = match ($type) {
            'phone', 'telephone' => 'tel',
            'multilinetext', 'multiline', 'message', 'paragraph', 'richtext' => 'textarea',
            'singlelinetext', 'name', 'address', 'regex', 'confirmation', 'confirm' => 'text',
            'dropdown', 'multipleselect', 'multiselect', 'categories', 'entries', 'tags', 'users', 'products', 'variants', 'dynamicrecipients' => 'select',
            'checkboxes', 'agree', 'consent', 'optin', 'checkbox' => 'checkbox',
            'radiobuttons', 'radios', 'radio' => 'radio',
            'datetime', 'date', 'time', 'datepicker' => 'date',
            'website', 'url' => 'url',
            'fileupload', 'file', 'files', 'filednd', 'filedraganddrop' => 'file',
            'hidden', 'invisible' => 'hidden',
            // Card details are never sent, whatever a payment field holds.
            'password', 'payment', 'creditcard', 'ccnumber', 'ccexpiry', 'cccvc' => 'password',
            default => $type,
        };

        return in_array($type, self::TYPES, true) ? $type : 'text';
    }

    /**
     * A value as text: lists joined with commas, booleans as Yes and No.
     */
    public static function stringify(mixed $value): string
    {
        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if (is_iterable($value)) {
            $parts = [];
            foreach ($value as $item) {
                $item = self::stringify($item);
                if ($item !== '') {
                    $parts[] = $item;
                }
            }

            return implode(', ', $parts);
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i');
        }

        if (is_object($value) && method_exists($value, '__toString')) {
            $value = (string) $value;
        }

        if (!is_scalar($value)) {
            return '';
        }

        return trim(mb_substr((string) $value, 0, 10000));
    }

    public static function cleanLabel(string $label): string
    {
        $label = html_entity_decode(strip_tags($label), ENT_QUOTES, 'UTF-8');
        $label = (string) preg_replace('/\s+/u', ' ', $label);
        $label = (string) preg_replace('/[\s*:]+$/u', '', trim($label));

        return mb_substr($label, 0, 190);
    }

    /**
     * The body for POST /api/v1/submissions. The Formcrier site is added by the queue job.
     *
     * @return array<string, mixed>
     */
    public function payload(string $siteId = ''): array
    {
        $payload = [
            'source' => 'craft',
            'form' => [
                'external_ref' => mb_substr($this->ref, 0, 190),
                'name' => mb_substr($this->name !== '' ? $this->name : $this->ref, 0, 190),
                'plugin' => $this->plugin,
            ],
            'fields' => SensitiveDataFilter::filter($this->fields),
            'submitted_at' => gmdate('c'),
            'meta' => array_filter(['ip' => $this->ip, 'user_agent' => $this->userAgent]),
        ];

        if ($this->pageUrl !== null && preg_match('#^https?://#i', $this->pageUrl)) {
            $payload['page_url'] = mb_substr($this->pageUrl, 0, 2048);
        }

        if ($siteId !== '') {
            $payload['site'] = $siteId;
        }

        return $payload;
    }
}
