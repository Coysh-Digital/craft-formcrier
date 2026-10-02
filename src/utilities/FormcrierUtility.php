<?php

namespace formcrier\craft\utilities;

use Craft;
use craft\base\Utility;
use formcrier\craft\Formcrier;

/**
 * Utilities → Formcrier: the connection, a test alert, a form sync and recent sends.
 */
class FormcrierUtility extends Utility
{
    public static function displayName(): string
    {
        return 'Formcrier';
    }

    public static function id(): string
    {
        return 'formcrier';
    }

    public static function icon(): ?string
    {
        return '@formcrier/craft/icons/formcrier.svg';
    }

    public static function contentHtml(): string
    {
        $plugin = Formcrier::getInstance();
        $hasKey = $plugin->getSettings()->getApiKey() !== '';

        // Show new forms (and switches changed in the dashboard) without a press of Sync forms.
        if ($hasKey && !$plugin->formSync->isFresh()) {
            $plugin->formSync->run();
        }

        return Craft::$app->getView()->renderTemplate('formcrier/_utility', [
            'hasKey' => $hasKey,
            'connection' => $hasKey ? $plugin->connection->get() : null,
            'site' => $hasKey ? $plugin->connection->site() : null,
            'blocked' => $plugin->connection->blocked(),
            'sends' => $plugin->sends->recent(),
            'known' => $plugin->formSync->known(),
        ]);
    }
}
