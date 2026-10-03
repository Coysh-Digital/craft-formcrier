<?php

namespace formcrier\craft\integrations;

use Craft;
use craft\events\ModelEvent;
use formcrier\craft\Formcrier;
use formcrier\craft\support\Capture;
use verbb\formie\base\CosmeticFieldInterface;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\events\SubmissionEvent;
use verbb\formie\fields\Password;
use verbb\formie\services\Submissions;
use yii\base\Event;

/**
 * Formie (3.x). Every form is synced to Formcrier, switched off, and finished
 * submissions are sent for the forms switched on there, like Freeform and the
 * WordPress plugin. Spam, incomplete pages and failed payments aren't sent.
 * Ref: formie-{handle}. Keys: fields[{handle}], as the script sees them.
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

        // Formie raises this once more after a Stripe payment completes; the submission id stops a second alert.
        Event::on(Submissions::class, Submissions::EVENT_AFTER_SUBMISSION, function(SubmissionEvent $event) {
            $submission = $event->submission;
            if (!$event->success || !$submission instanceof Submission || $submission->isSpam || $submission->isIncomplete) {
                return;
            }

            $capture = self::capture($submission);
            if ($capture !== null) {
                Formcrier::getInstance()->sends->push($capture);
            }
        });

        Event::on(Form::class, Form::EVENT_AFTER_SAVE, function(ModelEvent $event) {
            if (!$event->sender->getIsDraft() && !$event->sender->getIsRevision()) {
                Formcrier::getInstance()->formSync->queue();
            }
        });
        Event::on(Form::class, Form::EVENT_AFTER_DELETE, fn() => Formcrier::getInstance()->formSync->queue());
    }

    public static function capture(Submission $submission): ?Capture
    {
        $form = $submission->getForm();
        if (!$form) {
            return null;
        }

        $capture = new Capture('formie', 'formie-' . $form->handle, (string) $form->title);
        $capture->externalId = $submission->id !== null ? (string) $submission->id : null;

        foreach ($submission->getFields() as $field) {
            if ($field instanceof CosmeticFieldInterface || $field instanceof Password) {
                continue;
            }

            $capture->add('fields[' . $field->handle . ']', (string) $field->label, $field::class, $submission->getValueAsString($field->handle));
        }

        // Formie's own "collect IP" setting decides; nothing is taken from the request.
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
