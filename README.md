# Formcrier for Craft CMS

Get your form submissions on WhatsApp, SMS, Telegram, Slack, Teams or email within seconds, with [Formcrier](https://formcrier.com). Formie, Freeform and Craft's Contact Form plugin work with nothing to set up inside them; any other form can post to the plugin or call it from PHP.

## Requirements

- Craft CMS 5.0+, PHP 8.2+
- Optional: Formie 3 or 4, Freeform 5 (every edition), Contact Form 3
- A Formcrier account, free for 10 alerts a month ([create one](https://formcrier.com/register?utm_source=craft-plugin&utm_medium=plugin&utm_campaign=readme))

## Installation

```bash
composer require formcrier/craft-formcrier
php craft plugin/install formcrier
```

1. In Formcrier, go to **Integrations & API keys** and create a secret key.
2. Add it to `.env`: `FORMCRIER_API_KEY="sk_live_…"`. The plugin setting defaults to `$FORMCRIER_API_KEY`.
3. Check the connection in **Settings → Plugins → Formcrier**.

## Choosing forms

Open **Utilities → Formcrier**. Your forms are listed there, and in your Formcrier dashboard, switched off. Switch on the ones you want alerts for, then press **Send test alert**.

Forms are synced again whenever you save or delete one. A multi-page form alerts you once, when the last page is submitted.

## Formie, Freeform and Contact Form

Nothing to set up. Submissions Formie or Freeform mark as spam are never sent, and Contact Form submissions are sent once the email has gone (so a spam-flagged or failed message sends no alert).

## Other forms

**A plain HTML form** can post to the plugin. List it under **Custom forms** in the plugin settings (or in `config/formcrier.php`), then post to your page with the form's handle:

```twig
<form method="post" accept-charset="UTF-8">
    {{ csrfInput() }}
    {{ actionInput('formcrier/submit') }}
    {{ redirectInput('contact/thanks') }}
    {{ hiddenInput('formcrier[form]', 'booking') }}
    <input type="text" name="formcrier[check]" tabindex="-1" autocomplete="off" hidden>{# honeypot: leave empty #}

    <input type="text" name="fullName" placeholder="Your name">
    <input type="email" name="email" placeholder="Email">
    <textarea name="message"></textarea>
    <button>Send</button>
</form>
```

Every input is sent as a field, named as posted. The form must post to its own URL (as above), so Craft can redirect or re-render it. Forms whose handle isn't listed get a 400. Because `csrfInput()` is required, pages with these forms can't be statically cached.

```php
// config/formcrier.php
return [
    'forms' => [
        ['handle' => 'booking', 'name' => 'Booking request'],
    ],
];
```

**From PHP**, in a module or another plugin:

```php
use formcrier\craft\Formcrier;
use formcrier\craft\support\Capture;

$capture = new Capture('custom', 'custom-booking', 'Booking request');
$capture->add('fullName', 'Your name', 'text', $name);
$capture->add('email', 'Email', 'email', $email);
Formcrier::getInstance()->sends->push($capture);
```

Two events let you shape what's sent: `formcrier\craft\services\Sends::EVENT_BEFORE_SEND` (change the capture's fields, or set `isValid` to false to keep it) and `formcrier\craft\services\FormSync::EVENT_REGISTER_FORMS` (list your forms so they can be switched on before the first submission).

## How it sends

Submissions are sent from Craft's queue, so visitors never wait. If Formcrier can't be reached, the job tries again after 1 minute, 5 minutes, 30 minutes, 2 hours and 6 hours. Each submission is sent at most once.

**Utilities → Formcrier** shows the connection, your forms with a switch for each, the recent sends (never their content), and has **Send test alert** and **Sync forms** buttons. `php craft formcrier/forms/sync` syncs forms from the command line.

If the Formcrier script is also on the site, remove it, or add `window.formcrierServer = ["formie", "freeform"]` before it, so you don't get two alerts.

## Privacy

Each alert carries the form's field values, the page URL, the visitor's browser (user agent) and, when the form plugin collects it, their IP address (Formie and Freeform have a setting for this; Contact Form and custom forms always include it). Passwords, payment card numbers, and security and captcha tokens are removed before anything leaves your site. The plugin stores no submission content in Craft, only a log of each send for 30 days.

## Support

[hello@formcrier.com](mailto:hello@formcrier.com), or [open an issue](https://github.com/Coysh-Digital/craft-formcrier/issues).
