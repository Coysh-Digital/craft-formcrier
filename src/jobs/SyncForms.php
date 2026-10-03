<?php

namespace formcrier\craft\jobs;

use Craft;
use craft\queue\BaseJob;
use formcrier\craft\Formcrier;
use formcrier\craft\services\FormSync;
use yii\base\Exception;

/**
 * Sends the site's forms to Formcrier after one is saved or deleted, so the
 * control panel never waits on the API.
 */
class SyncForms extends BaseJob
{
    public function execute($queue): void
    {
        $plugin = Formcrier::getInstance();
        if ($plugin === null) {
            throw new Exception('The Formcrier plugin is disabled, so the forms were not synced.');
        }

        Craft::$app->getCache()->delete(FormSync::QUEUED);

        $response = $plugin->formSync->run();
        if (!$response->ok()) {
            Craft::warning("Formcrier couldn't sync the forms: {$response->message()}", 'formcrier');
        }
    }

    protected function defaultDescription(): ?string
    {
        return Craft::t('formcrier', 'Syncing forms with Formcrier');
    }
}
