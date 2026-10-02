<?php

namespace formcrier\craft\records;

use craft\db\ActiveRecord;

/**
 * One send, for the utility's list of recent sends. Never what the visitor entered.
 *
 * @property int $id
 * @property string $uuid
 * @property string $plugin
 * @property string $formRef
 * @property string $formName
 * @property string $status queued, retrying, sent, failed or skipped
 * @property int $attempts
 * @property string|null $error
 * @property string $dateCreated
 * @property string $dateUpdated
 */
class SendRecord extends ActiveRecord
{
    public const TABLE = '{{%formcrier_sends}}';

    public static function tableName(): string
    {
        return self::TABLE;
    }
}
