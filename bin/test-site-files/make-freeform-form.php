<?php
// Test-site helper: a Freeform form built the way Freeform's own form generator builds one.
use Solspace\Freeform\Freeform;
use Solspace\Freeform\controllers\api\FormsController;
use Solspace\Freeform\Events\Forms\PersistFormEvent;
use yii\base\Event;

Craft::$app->getUser()->setIdentity(craft\elements\User::find()->admin()->one());
$gen = Freeform::getInstance()->formGeneration;
$build = new ReflectionMethod($gen, 'buildPersistPayload');
$fields = [
    ['type' => 'Text', 'label' => 'Full name', 'handle' => 'fullName', 'pageIndex' => 0, 'required' => true],
    ['type' => 'Email', 'label' => 'Email', 'handle' => 'email', 'pageIndex' => 0],
    ['type' => 'Textarea', 'label' => 'How can we help?', 'handle' => 'message', 'pageIndex' => 0],
];
$payload = $build->invoke($gen, 'Quote request', 'quote', $fields, null);
$event = new PersistFormEvent($payload);
Event::trigger(FormsController::class, FormsController::EVENT_CREATE_FORM, $event);
Event::trigger(FormsController::class, FormsController::EVENT_UPSERT_FORM, $event);
if ($event->hasErrors()) { print_r($event->getResponseData()); exit(1); }
echo "freeform form ", $event->getForm()->getId(), "\n";
