<?php

namespace formcrier\craft\integrations;

use Craft;
use craft\elements\Asset;
use formcrier\craft\Formcrier;
use formcrier\craft\integrations\freeform\FormcrierWebhook;
use formcrier\craft\support\Capture;
use Solspace\Freeform\controllers\api\FormsController;
use Solspace\Freeform\Events\Integrations\RegisterIntegrationTypesEvent;
use Solspace\Freeform\Fields\Implementations\FileUploadField;
use Solspace\Freeform\Fields\Implementations\Pro\PasswordField;
use Solspace\Freeform\Form\Form;
use Solspace\Freeform\Freeform as FreeformPlugin;
use Solspace\Freeform\Services\Integrations\IntegrationsService;
use yii\base\Event;

/**
 * Freeform (5.x). Formcrier is a webhook-type integration (no edition needed),
 * added under Freeform → Settings → Integrations → Webhooks and switched on per
 * form. Freeform skips spam before webhooks run. Ref: freeform-{handle}.
 * Keys: the field handles, as the script sees them.
 */
final class Freeform
{
    public static function installed(): bool
    {
        return class_exists(FreeformPlugin::class) && Craft::$app->getPlugins()->isPluginEnabled('freeform');
    }

    public static function register(): void
    {
        if (!self::installed()) {
            return;
        }

        Event::on(IntegrationsService::class, IntegrationsService::EVENT_REGISTER_INTEGRATION_TYPES, function(RegisterIntegrationTypesEvent $event) {
            $event->addType(FormcrierWebhook::class);
        });

        Event::on(FormsController::class, FormsController::EVENT_AFTER_SAVE_FORM, fn() => Formcrier::getInstance()->formSync->run());
    }

    public static function capture(Form $form): Capture
    {
        $capture = new Capture('freeform', 'freeform-' . $form->getHandle(), $form->getName());
        $fields = $form->getSubmission()?->getFieldCollection() ?? $form->getLayout()->getFields();

        foreach ($fields->getStorableFields() as $field) {
            if (class_exists(PasswordField::class) && $field instanceof PasswordField) {
                continue;
            }

            $value = $field instanceof FileUploadField
                ? array_map(fn(Asset $asset) => $asset->getFilename(), Asset::find()->id((array) $field->getValue())->all())
                : $field->getValueAsString();

            $capture->add((string) $field->getHandle(), $field->getLabel(), $field->getType(), $value);
        }

        $capture->ip = $form->getSubmission()?->ip;

        return $capture;
    }

    /**
     * Every Freeform form, for Formcrier's list.
     *
     * @return list<array{ref: string, name: string, plugin: string, fields: list<array{key: string, label: string, type: string}>}>
     */
    public static function forms(): array
    {
        if (!self::installed()) {
            return [];
        }

        $forms = [];
        foreach (FreeformPlugin::getInstance()->forms->getAllNonArchivedForms() as $form) {
            $fields = [];
            foreach ($form->getLayout()->getFields()->getStorableFields() as $field) {
                if (!(class_exists(PasswordField::class) && $field instanceof PasswordField)) {
                    $fields[] = ['key' => (string) $field->getHandle(), 'label' => Capture::cleanLabel($field->getLabel()), 'type' => Capture::type($field->getType())];
                }
            }

            $forms[] = ['ref' => 'freeform-' . $form->getHandle(), 'name' => $form->getName(), 'plugin' => 'freeform', 'fields' => $fields];
        }

        return $forms;
    }
}
