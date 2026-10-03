<?php

namespace formcrier\craft\events;

use yii\base\Event;

/**
 * Raised by `FormSync::EVENT_REGISTER_FORMS` with every form about to be sent to
 * Formcrier's list. Add your own so they can be switched on before the first
 * submission, with the ref your captures use.
 */
class RegisterFormsEvent extends Event
{
    /** @var list<array{ref: string, name: string, plugin: string, fields: list<array{key: string, label: string, type: string}>}> */
    public array $forms = [];
}
