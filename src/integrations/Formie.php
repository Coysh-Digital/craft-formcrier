<?php

namespace formcrier\craft\integrations;

use Craft;
use craft\events\ModelEvent;
use formcrier\craft\Formcrier;
use formcrier\craft\support\Capture;
use verbb\formie\base\CosmeticFieldInterface;
use verbb\formie\elements\Form;
use verbb\formie\elements\Submission;
use verbb\formie\events\SubmissionCompleteEvent;
use verbb\formie\events\SubmissionEvent;
use verbb\formie\fields\Password;
use verbb\formie\services\Submissions;
use yii\base\Event;

/**
 * Formie (3 and 4). Every form is synced to Formcrier, switched off, and finished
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

        // Formie 4 raises afterComplete on the submission when it becomes complete, a payment replay included.
        // Formie 3 raised Submissions::EVENT_AFTER_SUBMISSION, and once more after a Stripe payment. Either way
        // the submission id stops a second alert. Constants are looked up by name so each version loads.
        if (defined(Submission::class . '::EVENT_AFTER_COMPLETE')) {
            Event::on(Submission::class, constant(Submission::class . '::EVENT_AFTER_COMPLETE'), function(Event $event) {
                /** @var SubmissionCompleteEvent $event */
                self::send($event->submission);
            });
        } elseif (defined(Submissions::class . '::EVENT_AFTER_SUBMISSION')) {
            Event::on(Submissions::class, constant(Submissions::class . '::EVENT_AFTER_SUBMISSION'), function(Event $event) {
                /** @var SubmissionEvent $event */
                if ($event->success) {
                    self::send($event->submission);
                }
            });
        }

        Event::on(Form::class, Form::EVENT_AFTER_SAVE, function(ModelEvent $event) {
            if (!$event->sender->getIsDraft() && !$event->sender->getIsRevision()) {
                Formcrier::getInstance()->formSync->queue();
            }
        });
        Event::on(Form::class, Form::EVENT_AFTER_DELETE, fn() => Formcrier::getInstance()->formSync->queue());
    }

    private static function send(?Submission $submission): void
    {
        if (!$submission instanceof Submission || $submission->isSpam || $submission->isIncomplete) {
            return;
        }

        $capture = self::capture($submission);
        if ($capture !== null) {
            Formcrier::getInstance()->sends->push($capture);
        }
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

            // Formie 4 renamed getValueAsString() (still there, but it logs a deprecation).
            // @phpstan-ignore function.alreadyNarrowedType (always true on Formie 4, which this is checked against)
            $value = method_exists($submission, 'getFieldValueAsString') ? $submission->getFieldValueAsString($field->handle) : $submission->getValueAsString($field->handle);
            $capture->add('fields[' . $field->handle . ']', (string) $field->label, $field::class, $value);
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
