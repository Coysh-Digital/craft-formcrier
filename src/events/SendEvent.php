<?php

namespace formcrier\craft\events;

use formcrier\craft\support\Capture;
use yii\base\Event;

/**
 * Raised by `Sends::EVENT_BEFORE_SEND` for every submission about to be queued.
 * Change the capture's fields, ref or name, or set `isValid` to false to keep it.
 */
class SendEvent extends Event
{
    public Capture $capture;

    public bool $isValid = true;
}
