<?php

namespace formcrier\craft\integrations;

use Craft;
use craft\events\ModelEvent;
use formcrier\craft\Formcrier;
use formcrier\craft\integrations\formie\FormcrierIntegration;
use formcrier\craft\support\Capture;
use verbb\formie\base\CosmeticFieldInterface;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\events\RegisterIntegrationsEvent;
use verbb\formie\fields\Password;
use verbb\formie\services\Integrations;
use yii\base\Event;

/**
 * Formie (3.x). Formcrier is a Miscellaneous integration, switched on per form
 * in the form's Integrations tab. Ref: formie-{handle}. Keys: fields[{handle}],
 * as the script sees them.
 */
final class Formie
{
    public static function installed(): bool
    {
        return class_exists(\verbb\formie\Formie::class) && Craft::$app->getPlugins()->isPluginEnabled('formie');
    }

    public static function register(): void
    {
        if (!self::installed()) {
            return;
        }

        Event::on(Integrations::class, Integrations::EVENT_REGISTER_INTEGRATIONS, function(RegisterIntegrationsEvent $event) {
            $event->miscellaneous[] = FormcrierIntegration::class;
        });

        Event::on(Form::class, Form::EVENT_AFTER_SAVE, function(ModelEvent $event) {
            if (!$event->sender->getIsDraft() && !$event->sender->getIsRevision()) {
                Formcrier::getInstance()->formSync->run();
            }
        });
    }

    public static function capture(Submission $submission): ?Capture
    {
        $form = $submission->getForm();
        if (!$form) {
            return null;
        }

        $capture = new Capture('formie', 'formie-' . $form->handle, (string) $form->title);

        foreach ($submission->getFields() as $field) {
            if ($field instanceof CosmeticFieldInterface || $field instanceof Password) {
                continue;
            }

            $capture->add('fields[' . $field->handle . ']', (string) $field->label, $field::class, $submission->getValueAsString($field->handle));
        }

        $capture->ip = $submission->ipAddress;

        return $capture;
    }

    /**
     * Every Formie form, for Formcrier's list.
     *
     * @return list<array{ref: string, name: string, plugin: string, fields: list<array{key: string, label: string, type: string}>}>
     */
    public static function forms(): array
    {
        if (!self::installed()) {
            return [];
        }

        $forms = [];
        /** @var Form $form */
        foreach (Form::find()->status(null)->all() as $form) {
            $fields = [];
            foreach ($form->getFields() as $field) {
                if (!$field instanceof CosmeticFieldInterface && !$field instanceof Password) {
                    $fields[] = ['key' => 'fields[' . $field->handle . ']', 'label' => Capture::cleanLabel((string) $field->label), 'type' => Capture::type($field::class)];
                }
            }

            $forms[] = ['ref' => 'formie-' . $form->handle, 'name' => (string) $form->title, 'plugin' => 'formie', 'fields' => $fields];
        }

        return $forms;
    }
}
