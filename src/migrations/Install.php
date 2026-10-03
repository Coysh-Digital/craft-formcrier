<?php

namespace formcrier\craft\migrations;

use craft\db\Migration;
use formcrier\craft\records\SendRecord;

class Install extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->tableExists(SendRecord::TABLE)) {
            $this->createTable(SendRecord::TABLE, [
                'id' => $this->primaryKey(),
                'uuid' => $this->char(36)->notNull(),
                'plugin' => $this->string(32)->notNull(),
                'externalId' => $this->string(64),
                'formRef' => $this->string(190)->notNull(),
                'formName' => $this->string(190)->notNull()->defaultValue(''),
                'status' => $this->string(16)->notNull(),
                'attempts' => $this->smallInteger()->unsigned()->notNull()->defaultValue(0),
                'error' => $this->string(190),
                'dateCreated' => $this->dateTime()->notNull(),
                'dateUpdated' => $this->dateTime()->notNull(),
                'uid' => $this->uid(),
            ]);
            $this->createIndex(null, SendRecord::TABLE, ['uuid'], true);
            $this->createIndex(null, SendRecord::TABLE, ['plugin', 'externalId']);
            $this->createIndex(null, SendRecord::TABLE, ['dateCreated']);
        }

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(SendRecord::TABLE);

        return true;
    }
}
