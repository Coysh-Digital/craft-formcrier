<?php

namespace formcrier\craft\controllers;

use Craft;
use craft\web\Controller;
use formcrier\craft\api\Client;
use formcrier\craft\Formcrier;
use yii\web\Response;

/**
 * The utility's buttons.
 */
class UtilityController extends Controller
{
    public function beforeAction($action): bool
    {
        $this->requirePostRequest();
        $this->requirePermission('utility:formcrier');

        return parent::beforeAction($action);
    }

    /** A test alert to every connected destination. */
    public function actionTest(): Response
    {
        $response = (new Client())->testAlert();
        $sent = (int) ($response->body['sent'] ?? 0);

        if (!$response->ok() || $sent === 0) {
            $message = $response->ok() ? (string) ($response->body['failed'][0]['message'] ?? '') : $response->message();

            return $this->asFailure(Craft::t('formcrier', 'Test alert not sent: {message}', ['message' => $message]));
        }

        return $this->asSuccess($sent === 1
            ? Craft::t('formcrier', 'Test alert sent. Check your phone.')
            : Craft::t('formcrier', '{count} test alerts sent. Check each destination.', ['count' => $sent]));
    }

    /** Sends the forms to Formcrier now, and checks the key again. */
    public function actionSync(): Response
    {
        $plugin = Formcrier::getInstance();
        $plugin->connection->forget();
        $response = $plugin->formSync->run();

        return $response->ok()
            ? $this->asSuccess(Craft::t('formcrier', 'Forms synced.'))
            : $this->asFailure($response->message());
    }
}
