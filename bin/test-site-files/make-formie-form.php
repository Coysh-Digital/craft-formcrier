<?php
// Test-site helper (bin/test-site): a Formie form from the Contact Form stencil.
use verbb\formie\Formie;
use verbb\formie\elements\Form;

$form = Form::find()->handle('contact')->one();
if (!$form) {
    $stencil = Formie::$plugin->getStencils()->getAllStencils()[0];
    $form = new Form();
    $form->title = 'Contact us';
    $form->handle = 'contact';
    $stencil->applyStencilToForm($form);
    Craft::$app->getElements()->saveElement($form);
}
echo "formie form {$form->id}\n";
