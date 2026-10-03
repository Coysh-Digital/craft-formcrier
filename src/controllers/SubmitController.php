<?php

namespace formcrier\craft\controllers;

use Craft;
use craft\web\Controller;
use formcrier\craft\Formcrier;
use formcrier\craft\support\RequestCapture;
use yii\web\BadRequestHttpException;
use yii\web\Response;

/**
 * actions/formcrier/submit: any plain HTML form on the site can post here, as long
 * as its handle is listed under Custom forms in the plugin settings. The visitor
 * always gets a success (a missing key or a blocked account is the site owner's
 * problem, shown in Utilities → Formcrier), except for an unlisted handle.
 */
class SubmitController extends Controller
{
    protected array|bool|int $allowAnonymous = self::ALLOW_ANONYMOUS_LIVE;

    public function actionIndex(): ?Response
    {
        $this->requirePostRequest();

        $request = $this->request;
        $meta = $request->getBodyParam('formcrier');
        $meta = is_array($meta) ? $meta : [];
        $handle = trim((string) ($meta['form'] ?? ''));
        $form = Formcrier::getInstance()->getSettings()->getForm($handle);

        if ($form === null) {
            throw new BadRequestHttpException('Unknown form. Add it under Custom forms in the Formcrier plugin settings.');
        }

        // A honeypot: people leave formcrier[check] empty, bots fill it. They're told it worked.
        if (trim((string) ($meta['check'] ?? '')) === '') {
            $capture = RequestCapture::fromParams($request->getBodyParams(), $form['handle'], $form['name']);
            $capture->ip = $request->getUserIP();

            if ($capture->fields !== []) {
                Formcrier::getInstance()->sends->push($capture);
            }
        }

        return $this->asSuccess(Craft::t('formcrier', 'Thanks, your message has been sent.'));
    }
}
