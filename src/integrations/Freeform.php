<?php

namespace formcrier\craft\integrations;

use Craft;
use craft\elements\Asset;
use formcrier\craft\Formcrier;
use formcrier\craft\support\Capture;
use Solspace\Freeform\controllers\api\FormsController;
use Solspace\Freeform\Elements\Submission;
use Solspace\Freeform\Events\Submissions\ProcessSubmissionEvent;
use Solspace\Freeform\Fields\Implementations\FileUploadField;
use Solspace\Freeform\Fields\Implementations\Pro\PasswordField;
use Solspace\Freeform\Form\Form;
use Solspace\Freeform\Freeform as FreeformPlugin;
use Solspace\Freeform\Services\FormsService;
use yii\base\Event;

/**
 * Freeform (5.x, every edition). Every form is synced to Formcrier, switched off,
 * and submissions are sent for the forms switched on there, like the WordPress
 * plugin. We listen where Freeform runs its own integrations (after any delayed
 * spam check) rather than registering one: integrations are a Pro feature, and
 * the event fires in every edition. Ref: freeform-{handle}. Keys: the field
 * handles, as the script sees them.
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

        // Fires for spam too when the spam folder is on, so the check matters.
        Event::on(Submission::class, Submission::EVENT_PROCESS_SUBMISSION, function(ProcessSubmissionEvent $event) {
            $form = $event->getForm();
            $submission = $event->getSubmission();
            if ($form->isMarkedAsSpam() || $submission->isSpam) {
                return;
            }

            Formcrier::getInstance()->sends->push(self::capture($form, $submission));
        });

        // Freeform 5.11 added an event after the form is saved; earlier versions have the upsert one.
        $saved = defined(FormsController::class . '::EVENT_AFTER_SAVE_FORM') ? 'EVENT_AFTER_SAVE_FORM' : 'EVENT_UPSERT_FORM';
        if (defined(FormsController::class . '::' . $saved)) {
            Event::on(FormsController::class, constant(FormsController::class . '::' . $saved), fn() => Formcrier::getInstance()->formSync->queue());
        }

        // Inherited from Freeform's BaseService, so it's looked up the same way.
        if (defined(FormsService::class . '::EVENT_AFTER_DELETE')) {
            Event::on(FormsService::class, constant(FormsService::class . '::EVENT_AFTER_DELETE'), fn() => Formcrier::getInstance()->formSync->queue());
        }
    }

    public static function capture(Form $form, ?Submission $submission = null): Capture
    {
        $submission ??= $form->getSubmission();
        $capture = new Capture('freeform', 'freeform-' . $form->getHandle(), $form->getName());
        // Null when the form doesn't store submissions; then nothing stops a repeat, and Freeform doesn't repeat.
        $capture->externalId = $submission !== null && $submission->id !== null ? (string) $submission->id : null;
        $fields = $submission?->getFieldCollection() ?? $form->getLayout()->getFields();

        foreach ($fields->getStorableFields() as $field) {
            if (class_exists(PasswordField::class) && $field instanceof PasswordField) {
                continue;
            }

            $value = $field instanceof FileUploadField
                ? array_map(fn(Asset $asset) => $asset->getFilename(), Asset::find()->id((array) $field->getValue())->all())
                : $field->getValueAsString();

            $capture->add((string) $field->getHandle(), $field->getLabel(), $field->getType(), $value);
        }

        // Freeform's own "collect IP" setting decides; nothing is taken from the request.
        $capture->ip = $submission?->ip;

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
