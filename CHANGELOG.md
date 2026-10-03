# Release Notes for Formcrier

## 1.0.0 - 2026-10-02

- Initial release. Sends Formie 3, Freeform 5 and Contact Form submissions to Formcrier from Craft's queue, retrying for up to six hours if Formcrier can't be reached.
- Every form is synced to Formcrier when it's saved or deleted, switched off; switch forms on in Utilities → Formcrier or the Formcrier dashboard. Works with every Formie and Freeform edition, with nothing to set up inside either.
- Plain HTML forms can post to `actions/formcrier/submit` once listed under Custom forms, and PHP code can send any submission with `Formcrier::getInstance()->sends->push()`. `Sends::EVENT_BEFORE_SEND` and `FormSync::EVENT_REGISTER_FORMS` let modules shape what's sent.
- Spam, unfinished multi-page submissions, passwords, card numbers and security tokens are never sent.
- Utilities → Formcrier shows the connection, your forms and recent sends, with Send test alert and Sync forms buttons; `php craft formcrier/forms/sync` syncs from the command line.
