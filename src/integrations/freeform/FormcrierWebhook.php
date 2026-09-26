<?php

namespace formcrier\craft\integrations\freeform;

use formcrier\craft\Formcrier;
use formcrier\craft\integrations\Freeform;
use Solspace\Freeform\Attributes\Integration\Type;
use Solspace\Freeform\Form\Form;
use Solspace\Freeform\Library\Integrations\BaseIntegration;
use Solspace\Freeform\Library\Integrations\Types\Webhooks\WebhookIntegrationInterface;

/**
 * Formcrier in Freeform's webhook integrations. The key and site come from the
 * Formcrier plugin's settings. Sending happens in Formcrier's own queue job,
 * which retries.
 */
#[Type(
    name: 'Formcrier',
    type: Type::TYPE_WEBHOOKS,
    readme: __DIR__ . '/README.md',
    iconPath: __DIR__ . '/../../icons/formcrier.svg',
)]
class FormcrierWebhook extends BaseIntegration implements WebhookIntegrationInterface
{
    public function trigger(Form $form): void
    {
        Formcrier::getInstance()->sends->push(Freeform::capture($form));
    }
}
