<?php

namespace formcrier\craft\support;

/**
 * A submission from a plain HTML form posted to actions/formcrier/submit. Every
 * input is a field, named as posted, apart from Craft's own and the formcrier[...]
 * block. Ref: custom-{handle}, as a form the listener script never saw.
 */
final class RequestCapture
{
    /** Inputs that belong to Craft or this plugin, never to the visitor. */
    private const SKIP = ['action', 'redirect', 'craft_csrf_token', 'formcrier'];

    /**
     * @param array<array-key, mixed> $body The posted body parameters.
     */
    public static function fromParams(array $body, string $handle, string $name): Capture
    {
        $capture = new Capture('custom', 'custom-' . $handle, $name !== '' ? $name : $handle);

        foreach ($body as $key => $value) {
            $key = (string) $key;
            if ($key === '' || in_array(strtolower($key), self::SKIP, true)) {
                continue;
            }

            if (is_array($value) && !array_is_list($value)) {
                foreach ($value as $subKey => $subValue) {
                    $capture->add($key . '[' . $subKey . ']', self::label($key . ' ' . $subKey), self::type((string) $subKey, $subValue), $subValue);
                }
                continue;
            }

            $capture->add($key, self::label($key), self::type($key, $value), $value);
        }

        return $capture;
    }

    /** "Phone number" from "phoneNumber", "phone_number" or "phone-number". */
    public static function label(string $key): string
    {
        $label = (string) preg_replace('/([a-z0-9])([A-Z])/', '$1 $2', $key);
        $label = (string) preg_replace('/[_\-\[\]]+/', ' ', $label);
        $label = trim((string) preg_replace('/\s+/', ' ', $label));

        return Capture::cleanLabel(ucfirst(strtolower($label)));
    }

    /** A guess at the type from the input's name and value; the sensitive filter handles passwords. */
    public static function type(string $key, mixed $value): string
    {
        $key = strtolower($key);

        return match (true) {
            is_array($value) => 'select',
            is_string($value) && str_contains($value, "\n") => 'textarea',
            (bool) preg_match('/pass(word|wd)|^pwd$/', $key) => 'password',
            (bool) preg_match('/e-?mail/', $key) => 'email',
            (bool) preg_match('/phone|mobile|^tel/', $key) => 'tel',
            (bool) preg_match('/^(url|website|web|site)$/', $key) => 'url',
            (bool) preg_match('/message|comments?|enquiry|inquiry|details|notes|description/', $key) => 'textarea',
            default => 'text',
        };
    }
}
