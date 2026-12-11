# Release Notes for Formcrier

## 1.1.0 - 2026-12-11

- Formie 4 support. Formie 4 removed the event 1.0.0 listened to, which stopped Craft from loading at all; the plugin now listens to `afterComplete` on Formie 4 and still works with Formie 3.
- Craft's Contact Form plugin is sent too, and plain HTML forms can post to `actions/formcrier/submit` once listed under Custom forms. PHP code can send any submission with `Formcrier::getInstance()->sends->push()`. `Sends::EVENT_BEFORE_SEND` and `FormSync::EVENT_REGISTER_FORMS` let modules shape what's sent.
- Fixed: Freeform's dashed field types (`cc-number`, `multiple-select`, `file-dnd`) are matched correctly, so card fields are filtered as sensitive.
- Fixed: the key was checked with a call to Formcrier during the visitor's request. The queue job does it now, so a slow Formcrier never slows a form.
- Fixed: Formie raises its event again after a Stripe payment; a submission is now sent once.
- Fixed: saving or deleting a form no longer waits on Formcrier; forms sync from the queue.
- Fixed: a failed test alert no longer throws, and the request's IP is no longer sent when the form plugin didn't collect one.
- Upgrading from 1.0.0 needs `php craft up` (or the Control Panel's update prompt): it adds one column to the plugin's send log.

## 1.0.0 - 2026-10-02

- Initial release. Sends Formie 3 and Freeform 5 submissions to Formcrier from Craft's queue, retrying for up to six hours if Formcrier can't be reached.
- Every form is synced to Formcrier when it's saved, switched off; switch forms on in Utilities → Formcrier or the Formcrier dashboard. Works with every Formie and Freeform edition, with nothing to set up inside either.
- Spam, unfinished multi-page submissions, passwords, card numbers and security tokens are never sent.
- Utilities → Formcrier shows the connection, your forms and recent sends, with Send test alert and Sync forms buttons; `php craft formcrier/forms/sync` syncs from the command line.
