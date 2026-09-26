<?php

namespace formcrier\craft\integrations\formie;

use Craft;
use formcrier\craft\Formcrier;
use formcrier\craft\integrations\Formie;
use verbb\formie\base\Integration;
use verbb\formie\base\Miscellaneous;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\models\IntegrationFormSettings;
use verbb\formie\models\Stencil;

/**
 * Formcrier in Formie's Integrations. The key and site come from the Formcrier
 * plugin's settings, so there's nothing to set here beyond switching it on for a
 * form. Sending happens in Formcrier's own queue job, which retries.
 */
class FormcrierIntegration extends Miscellaneous
{
    public static function displayName(): string
    {
        return 'Formcrier';
    }

    public function getDescription(): string
    {
        return Craft::t('formcrier', 'Get submissions on WhatsApp, SMS, Telegram, Slack, Teams or email within seconds.');
    }

    public function getIconUrl(): string
    {
        return Craft::$app->getAssetManager()->getPublishedUrl('@formcrier/craft/icons', true, 'formcrier.svg');
    }

    public function getSettingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('formcrier/_formie/plugin-settings', $this->getSettingsHtmlVariables() + [
            'connection' => Formcrier::getInstance()->connection->get(),
        ]);
    }

    public function getFormSettingsHtml(Form|Stencil $form): string
    {
        return Craft::$app->getView()->renderTemplate('formcrier/_formie/form-settings', $this->getFormSettingsHtmlVariables($form));
    }

    public function fetchFormSettings(): IntegrationFormSettings
    {
        return new IntegrationFormSettings([]);
    }

    public function fetchConnection(): bool
    {
        $me = Formcrier::getInstance()->connection->get(true);
        if (empty($me['ok'])) {
            Integration::error($this, (string) ($me['message'] ?? 'Formcrier could not be reached.'), true);

            return false;
        }

        return true;
    }

    public function sendPayload(Submission $submission): bool
    {
        // Formie also runs integrations when a submission is marked as not spam.
        if ($submission->isSpam) {
            return true;
        }

        $capture = Formie::capture($submission);
        if ($capture !== null) {
            Formcrier::getInstance()->sends->push($capture);
        }

        return true;
    }
}
