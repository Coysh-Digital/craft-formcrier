# Formcrier for Craft CMS: project guide

The Craft 5 plugin (`formcrier/craft-formcrier`, handle `formcrier`) that sends Formie and Freeform submissions to Formcrier. It's a submodule of the Formcrier app at `plugins/craft`; the app's project guide (`AGENTS.md`) covers the API it talks to. Keep this file short and current.

## What it does

- **No integrations to set up.** Every form is synced to Formcrier switched off (`FormSync`), and `Sends::push()` sends only the forms switched on there, like the WordPress plugin. Utilities → Formcrier switches them (`PATCH /forms/{id}`).
- **Formie:** listens to `Submissions::EVENT_AFTER_SUBMISSION`, skipping failed, spam and incomplete (multi-page) submissions.
- **Freeform:** listens to `Submission::EVENT_PROCESS_SUBMISSION`, where Freeform runs its own integrations (after any delayed spam check), skipping spam like its webhooks do. Don't register a Freeform integration: before 5.11 they only load in the Pro edition. The form-save event was renamed in 5.11, so it's looked up with `defined()`. coysh.digital runs 5.10 Express; test there when this changes.
- `integrations/Formie.php` and `Freeform.php` do the hooking, capturing and form listing. They're safe to load without the form plugin.
- `Sends::push()` records a send (`formcrier_sends`, no content) and queues `jobs/SendSubmission`. The job posts to `POST /api/v1/submissions` with the send's UUID as `Idempotency-Key`. On a timeout, a 429 or a 5xx it re-queues itself with a delay (1m, 5m, 30m, 2h, 6h). A 401 or `plan_upgrade_required` stops sending (`Connection::block()`).
- `FormSync` sends every form to `PUT /api/v1/forms/sync` when a form is saved, from the utility, and via `php craft formcrier/forms/sync`. Forms known to be switched off aren't sent. A "switched off" answer older than 10 minutes is checked again in the job, because forms are switched on in the Formcrier dashboard.
- The key is an env setting (`$FORMCRIER_API_KEY`). `FORMCRIER_API_URL` or the `apiUrl` setting points the plugin at staging or a local copy.

## Rules

- **Refs and keys match the listener script** (`snippet/src/adapters` in the app), so Formcrier adopts the script's form when a site switches over:
  - Formie: `formie-{handle}`, with field keys `fields[{handle}]`.
  - Freeform: `freeform-{handle}`, with field keys `{handle}`.
- **`support/SensitiveDataFilter` is a copy of the app's.** `tests/Fixtures/sensitive-fields.json` is copied from the app; update both together.
- Craft coding standards (ECS). PHPStan scans Formie and Freeform from the test site's vendor folder.

## Commands (run inside DDEV: `ddev exec …`)

| Task | Command |
|---|---|
| All checks (ECS, PHPStan, PHPUnit) | `composer check` (needs the test site for PHPStan) |
| Test site (Craft, Formie, Freeform, a form of each) | `bin/test-site`, then https://formcrier-craft.ddev.site/admin (admin / adminadmin); forms at `/contact` and `/quote` |
| Run the queue | `ddev exec 'cd craft && php craft queue/run -v'` |

## Local testing

- The DDEV project is `formcrier-craft`, and the Craft install lives in `craft/` (gitignored). It requires this plugin as a Composer path repository. `.ddev/docker-compose.formcrier-api.yaml` routes `api.formcrier.ddev.site` through DDEV's router to the app.
- Freeform forms made outside its builder need a site assigned (`php craft freeform/forms/sites --forms=quote --sites=default`), and render field by field (`bin/test-site-files/quote.twig`).
- DDEV on macOS syncs with Mutagen, so run `ddev mutagen sync` if a change doesn't show.
- Develop in `~/www/craft-formcrier` (DDEV won't run a project inside the app's), and update the app's submodule pointer after pushing.
