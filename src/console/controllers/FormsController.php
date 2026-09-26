<?php

namespace formcrier\craft\console\controllers;

use craft\console\Controller;
use craft\helpers\Console;
use formcrier\craft\Formcrier;
use yii\console\ExitCode;

/**
 * Formcrier forms.
 */
class FormsController extends Controller
{
    /**
     * Sends every Formie and Freeform form to Formcrier, so they appear in the dashboard.
     */
    public function actionSync(): int
    {
        $response = Formcrier::getInstance()->formSync->run();

        if (!$response->ok()) {
            $this->stderr($response->message() . PHP_EOL, Console::FG_RED);

            return ExitCode::UNSPECIFIED_ERROR;
        }

        foreach ((array) ($response->body['forms'] ?? []) as $form) {
            $this->stdout(sprintf('%-40s %s%s', $form['external_ref'], $form['enabled'] ? 'on ' : 'off', PHP_EOL));
        }

        return ExitCode::OK;
    }
}
