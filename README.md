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

## Formie

In **Formie → Settings → Integrations → Miscellaneous**, add a **Formcrier** integration. Then switch it on in each form's **Integrations** tab.

## Freeform

In **Freeform → Settings → Integrations → Webhooks**, add a **Formcrier** integration. Then switch it on in each form's integration settings. Works with every Freeform edition.

## How it sends

Submissions are sent from Craft's queue, so visitors never wait. If Formcrier can't be reached, the job tries again after 1 minute, 5 minutes, 30 minutes, 2 hours and 6 hours. Each submission is sent at most once. Spam is never sent.

Passwords, payment card numbers, and security and captcha tokens are removed before anything leaves your site.

**Utilities → Formcrier** shows the connection, your forms and whether their alerts are on, the recent sends (never their content), and has **Send test alert** and **Sync forms** buttons. `php craft formcrier/forms/sync` syncs forms from the command line.

If the Formcrier script is also on the site, remove it, or add `window.formcrierServer = ["formie", "freeform"]` before it, so you don't get two alerts.
