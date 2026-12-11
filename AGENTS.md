# Formcrier for Craft CMS: project guide

The Craft 5 plugin (`formcrier/craft-formcrier`, handle `formcrier`) that sends Formie, Freeform, Contact Form and custom form submissions to Formcrier. It's a submodule of the Formcrier app at `plugins/craft`; the app's project guide (`AGENTS.md`) covers the API it talks to. Keep this file short and current.

## What it does

- **No integrations to set up.** Every form is synced to Formcrier switched off (`FormSync`), and `Sends::push()` sends only the forms switched on there, like the WordPress plugin. Utilities → Formcrier switches them (`PATCH /forms/{id}`).
- **Formie 3 and 4:** Formie 4 removed `Submissions::EVENT_AFTER_SUBMISSION` (referencing it is a fatal error that stops Craft loading), so the plugin listens to `Submission::EVENT_AFTER_COMPLETE` when it exists and the old event otherwise, both looked up with `defined()`. Spam and incomplete (multi-page) submissions are skipped. Both fire again after a Stripe payment, so the submission id goes on the send (`externalId`) and `Sends::push()` skips a repeat. Values are read with `getFieldValueAsString()` (4), falling back to the deprecated `getValueAsString()` (3).
- **Freeform:** listens to `Submission::EVENT_PROCESS_SUBMISSION`, where Freeform runs its own integrations (after any delayed spam check). It fires for spam too when the spam folder is on, so `isMarkedAsSpam()` is checked. Don't register a Freeform integration: integrations are a Pro feature, the event isn't. Field types are kebab-case (`radios`, `multiple-select`, `file-dnd`); `Capture::type()` strips dashes. `FormsController::EVENT_AFTER_SAVE_FORM` was added in 5.11; earlier versions get `EVENT_UPSERT_FORM`, so both are looked up with `defined()`. coysh.digital runs 5.19 Express; the test site runs 5.19.6.
- **Contact Form** (`craftcms/contact-form`): listens to `Mailer::EVENT_AFTER_SEND`, ref `contact-form`, keys `fromName`, `fromEmail`, `subject`, `message` or `message[…]`.
- **Plain HTML forms** post to `actions/formcrier/submit` (`controllers/SubmitController`) with `formcrier[form]` = a handle listed in the `forms` setting; unlisted handles get a 400, a filled `formcrier[check]` honeypot gets a silent success. `support/RequestCapture` turns the body into a Capture (ref `custom-{handle}`).
- **Custom code** calls `Sends::push(Capture)`. `Sends::EVENT_BEFORE_SEND` (cancelable) and `FormSync::EVENT_REGISTER_FORMS` are the public events.
- `integrations/*.php` do the hooking, capturing and form listing. They're safe to load without the form plugin.
- `Sends::push()` never waits on Formcrier: it records a send (`formcrier_sends`, no content) and queues `jobs/SendSubmission`. The job checks the key (`Connection::get()`, cached ten minutes), resolves the Formcrier site from the request host, and posts to `POST /api/v1/submissions` with the send's UUID as `Idempotency-Key`. On a timeout, a 429 or a 5xx it re-queues itself with a delay (1m, 5m, 30m, 2h, 6h). A 401 or `plan_upgrade_required` stops sending (`Connection::block()`) until `/me` succeeds again.
- `FormSync` sends every form to `PUT /api/v1/forms/sync`: from `jobs/SyncForms` when a form is saved or deleted (`FormSync::queue()`, one job per minute), from the utility, and via `php craft formcrier/forms/sync`. Forms known to be switched off aren't sent. A "switched off" answer older than 10 minutes is checked again in the job, because forms are switched on in the Formcrier dashboard. Caches are keyed per API key.
- IP addresses come from the form plugin (its "collect IP" setting), never from the request, except for Contact Form and plain forms.
- The key is an env setting (`$FORMCRIER_API_KEY`). `FORMCRIER_API_URL` or the `apiUrl` setting points the plugin at staging or a local copy.

## Rules

- **Refs and keys match the listener script** (`snippet/src/adapters` in the app), so Formcrier adopts the script's form when a site switches over:
  - Formie: `formie-{handle}`, with field keys `fields[{handle}]`.
  - Freeform: `freeform-{handle}`, with field keys `{handle}`.
  - Contact Form: `contact-form`, with the input names. Plain forms: `custom-{handle}`, with the input names.
- `Capture` validates the `plugin` slug (`[a-z0-9-]`, 32 chars) because `formcrier_sends.plugin` is 32 chars and the record saves without validation.
- **`support/SensitiveDataFilter` is a copy of the app's.** `tests/Fixtures/sensitive-fields.json` is copied from the app; update both together.
- Craft coding standards (ECS). PHPStan scans Formie, Freeform and Contact Form from the test site's vendor folder.
- **Schema changes need an upgrade migration** (`src/migrations/m{yymmdd_hhmmss}_name.php`, idempotent) and a `schemaVersion` bump. `Install` only runs on fresh installs, so a column added there alone breaks every existing site on its next submission.

## Commands (run inside DDEV: `ddev exec …`)

| Task | Command |
|---|---|
| All checks (ECS, PHPStan, PHPUnit) | `composer check` (needs the test site for PHPStan) |
| Test site (Craft, Formie 4, Freeform 5.19, Contact Form, a form of each) | `bin/test-site`, then https://formcrier-craft.ddev.site/admin (admin / adminadmin); forms at `/contact` and `/quote` |
| Run the queue | `ddev exec 'cd craft && php craft queue/run -v'` |

## Local testing

- The DDEV project is `formcrier-craft`, and the Craft install lives in `craft/` (gitignored). It requires this plugin as a Composer path repository. `.ddev/docker-compose.formcrier-api.yaml` routes `api.formcrier.ddev.site` through DDEV's router to the app.
- Freeform forms made outside its builder need a site assigned (`php craft freeform/forms/sites --forms=quote --sites=default`), and render field by field (`bin/test-site-files/quote.twig`).
- DDEV on macOS syncs with Mutagen, so run `ddev mutagen sync` if a change doesn't show.
- Develop in `~/www/craft-formcrier` (DDEV won't run a project inside the app's), and update the app's submodule pointer after pushing.
