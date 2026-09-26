<?php
// Test-site helper (bin/test-site): a Formie form from the Contact Form stencil, with the Formcrier integration on.
use verbb\formie\Formie;
use verbb\formie\elements\Form;
use formcrier\craft\integrations\formie\FormcrierIntegration;

$service = Formie::$plugin->getIntegrations();
$integration = $service->getIntegrationByHandle('formcrier');
if (!$integration) {
    $integration = $service->createIntegration(['type' => FormcrierIntegration::class, 'name' => 'Formcrier', 'handle' => 'formcrier', 'enabled' => true]);
    if (!$service->saveIntegration($integration)) { print_r($integration->getErrors()); exit(1); }
}
echo "integration {$integration->id}\n";

$form = Form::find()->handle('contact')->one();
if (!$form) {
    $stencil = Formie::$plugin->getStencils()->getAllStencils()[0];
    $form = new Form();
    $form->title = 'Contact us';
    $form->handle = 'contact';
    $stencil->applyStencilToForm($form);
    Craft::$app->getElements()->saveElement($form);
}
$form->settings->integrations = ['formcrier' => ['enabled' => true]];
Craft::$app->getElements()->saveElement($form);
echo "enabled for form: ", count($service->getAllEnabledIntegrationsForForm($form)), "\n";
echo "connected: ", var_export($integration->checkConnection(false), true), "\n";
