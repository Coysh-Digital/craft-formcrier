# Formcrier for Craft CMS

Get your Formie and Freeform submissions on WhatsApp, SMS, Telegram, Slack, Teams or email within seconds, with [Formcrier](https://formcrier.com).

## Requirements

- Craft CMS 5, PHP 8.2+
- Formie 3 and/or Freeform 5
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

Open **Utilities → Formcrier**. Your Formie and Freeform forms are listed there, and in your Formcrier dashboard, switched off. Switch on the ones you want alerts for, then press **Send test alert**.

Forms are synced again whenever you save one. It works with every edition of Formie 3 and Freeform 5, and needs no setup inside either. A multi-page form alerts you once, when the last page is submitted.

## How it sends

Submissions are sent from Craft's queue, so visitors never wait. If Formcrier can't be reached, the job tries again after 1 minute, 5 minutes, 30 minutes, 2 hours and 6 hours. Each submission is sent at most once. Submissions Formie or Freeform mark as spam are never sent.

Passwords, payment card numbers, and security and captcha tokens are removed before anything leaves your site.

**Utilities → Formcrier** shows the connection, your forms with a switch for each, the recent sends (never their content), and has **Send test alert** and **Sync forms** buttons. `php craft formcrier/forms/sync` syncs forms from the command line.

If the Formcrier script is also on the site, remove it, or add `window.formcrierServer = ["formie", "freeform"]` before it, so you don't get two alerts.
