<?php
// Test-site helper: a Freeform form built the way Freeform's own form generator builds one.
use Solspace\Freeform\Freeform;
use Solspace\Freeform\controllers\api\FormsController;
use Solspace\Freeform\Events\Forms\PersistFormEvent;
use yii\base\Event;
use Solspace\Freeform\Models\IntegrationModel;
use Solspace\Freeform\Records\Form\FormIntegrationRecord;
use formcrier\craft\integrations\freeform\FormcrierWebhook;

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

// The Formcrier webhook integration, switched on for this form.

$service = Freeform::getInstance()->integrations;
$model = $service->getByHandle('formcrier');
if (!$model) {
    $model = IntegrationModel::create('webhooks');
    $model->name = 'Formcrier';
    $model->handle = 'formcrier';
    $model->class = FormcrierWebhook::class;
    $model->enabled = true;
    if (!$service->save($model, $model->getIntegrationObject())) { print_r($model->getErrors()); exit(1); }
}
$record = new FormIntegrationRecord();
$record->formId = $event->getForm()->getId();
$record->integrationId = $model->id;
$record->enabled = true;
$record->metadata = '{}';
$record->save();
echo "integration {$model->id} on form {$record->formId}\n";