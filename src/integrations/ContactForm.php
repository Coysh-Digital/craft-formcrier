<?php

namespace formcrier\craft\integrations;

use Craft;
use craft\contactform\events\SendEvent;
use craft\contactform\Mailer;
use craft\web\Request;
use formcrier\craft\Formcrier;
use formcrier\craft\support\Capture;
use formcrier\craft\support\RequestCapture;
use yii\base\Event;

/**
 * Craft's Contact Form plugin (craftcms/contact-form 3.x). It has one form and no
 * handles, so the ref is "contact-form". Keys are the input names the listener
 * script sees: fromName, fromEmail, subject and message, or message[Label] when
 * the template splits the message into several inputs. We listen after the email
 * is sent, which Contact Form skips for spam, so no alert is sent if the email fails.
 */
final class ContactForm
{
    public const REF = 'contact-form';

    public static function installed(): bool
    {
        return class_exists(Mailer::class) && Craft::$app->getPlugins()->isPluginEnabled('contact-form');
    }

    public static function register(): void
    {
        if (!self::installed()) {
            return;
        }

        Event::on(Mailer::class, Mailer::EVENT_AFTER_SEND, function(SendEvent $event) {
            if ($event->isSpam) {
                return;
            }

            $submission = $event->submission;
            $capture = self::capture($submission->fromName, $submission->fromEmail, $submission->subject, $submission->message);

            // Contact Form has no "collect IP" setting, so these come from the request (see the README's privacy note).
            $request = Craft::$app->getRequest();
            if ($request instanceof Request) {
                $capture->ip = $request->getUserIP();
            }

            Formcrier::getInstance()->sends->push($capture);
        });
    }

    /**
     * @param string|array<array-key, mixed>|null $message One message, or one per input when the template uses message[...]
     */
    public static function capture(?string $fromName, ?string $fromEmail, ?string $subject, string|array|null $message): Capture
    {
        $capture = new Capture(self::REF, self::REF, 'Contact Form');
        $capture->add('fromName', 'Name', 'text', $fromName);
        $capture->add('fromEmail', 'Email', 'email', $fromEmail);
        $capture->add('subject', 'Subject', 'text', $subject);

        if (is_array($message)) {
            foreach ($message as $key => $value) {
                $capture->add('message[' . $key . ']', RequestCapture::label((string) $key), is_array($value) ? 'text' : 'textarea', $value);
            }
        } else {
            $capture->add('message', 'Message', 'textarea', $message);
        }

        return $capture;
    }

    /**
     * The one form, for Formcrier's list.
     *
     * @return list<array{ref: string, name: string, plugin: string, fields: list<array{key: string, label: string, type: string}>}>
     */
    public static function forms(): array
    {
        if (!self::installed()) {
            return [];
        }

        return [[
            'ref' => self::REF,
            'name' => 'Contact Form',
            'plugin' => self::REF,
            'fields' => [
                ['key' => 'fromName', 'label' => 'Name', 'type' => 'text'],
                ['key' => 'fromEmail', 'label' => 'Email', 'type' => 'email'],
                ['key' => 'subject', 'label' => 'Subject', 'type' => 'text'],
                ['key' => 'message', 'label' => 'Message', 'type' => 'textarea'],
            ],
        ]];
    }
}
