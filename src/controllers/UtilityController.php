<?php

namespace formcrier\craft\controllers;

use Craft;
use craft\web\Controller;
use formcrier\craft\api\Client;
use formcrier\craft\Formcrier;
use yii\web\Response;

/**
 * The utility's buttons. They post back to the utility page, so a failure
 * returns null and Craft shows the error flash there.
 */
class UtilityController extends Controller
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $this->requirePostRequest();
        $this->requirePermission('utility:formcrier');

        return true;
    }

    /** A test alert to every connected destination. */
    public function actionTest(): ?Response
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

    /** Switches a form's alerts on or off. */
    public function actionToggle(): ?Response
    {
        $ref = (string) $this->request->getRequiredBodyParam('ref');
        $enabled = (bool) $this->request->getRequiredBodyParam('enabled');
        $response = Formcrier::getInstance()->formSync->setEnabled($ref, $enabled);

        if (!$response->ok()) {
            return $this->asFailure($response->message());
        }

        $name = (string) ($response->body['form']['name'] ?? $ref);

        return $this->asSuccess($enabled
            ? Craft::t('formcrier', 'Alerts are on for {form}.', ['form' => $name])
            : Craft::t('formcrier', 'Alerts are off for {form}.', ['form' => $name]));
    }

    /** Sends the forms to Formcrier now, and checks the key again. */
    public function actionSync(): ?Response
    {
        $plugin = Formcrier::getInstance();
        $plugin->connection->forget();
        $response = $plugin->formSync->run();

        return $response->ok()
            ? $this->asSuccess(Craft::t('formcrier', 'Forms synced.'))
            : $this->asFailure($response->message());
    }
}
