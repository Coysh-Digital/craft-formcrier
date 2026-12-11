<?php

namespace formcrier\craft;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use craft\console\Application as ConsoleApplication;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Gc;
use craft\services\Utilities;
use formcrier\craft\integrations\ContactForm;
use formcrier\craft\integrations\Formie;
use formcrier\craft\integrations\Freeform;
use formcrier\craft\models\Settings;
use formcrier\craft\services\Connection;
use formcrier\craft\services\FormSync;
use formcrier\craft\services\Sends;
use formcrier\craft\utilities\FormcrierUtility;
use yii\base\Event;

/**
 * Formcrier for Craft CMS: sends form submissions to Formcrier, which alerts the
 * site owner on WhatsApp, SMS, Telegram, Slack, Teams or email. Formie, Freeform
 * and the Contact Form plugin are hooked automatically; plain HTML forms can post
 * to actions/formcrier/submit; anything else can call `sends->push()`.
 *
 * @property-read Connection $connection
 * @property-read FormSync $formSync
 * @property-read Sends $sends
 * @method Settings getSettings()
 */
class Formcrier extends Plugin
{
    public string $schemaVersion = '1.1.0';

    public bool $hasCpSettings = true;

    public static function config(): array
    {
        return [
            'components' => [
                'connection' => Connection::class,
                'formSync' => FormSync::class,
                'sends' => Sends::class,
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        if (Craft::$app instanceof ConsoleApplication) {
            $this->controllerNamespace = 'formcrier\\craft\\console\\controllers';
        }

        Event::on(Utilities::class, Utilities::EVENT_REGISTER_UTILITIES, function(RegisterComponentTypesEvent $event) {
            $event->types[] = FormcrierUtility::class;
        });

        // Recent sends are kept for 30 days.
        Event::on(Gc::class, Gc::EVENT_RUN, fn() => $this->sends->prune());

        // Form plugins may load after us, so hook in once every plugin has loaded.
        Craft::$app->onInit(function() {
            Formie::register();
            Freeform::register();
            ContactForm::register();
        });
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('formcrier/_settings', [
            'settings' => $this->getSettings(),
            'connection' => $this->getSettings()->getApiKey() !== '' ? $this->connection->get(true) : null,
        ]);
    }

    protected function afterUninstall(): void
    {
        $this->connection->forget();
        $this->formSync->forget();
    }
}
