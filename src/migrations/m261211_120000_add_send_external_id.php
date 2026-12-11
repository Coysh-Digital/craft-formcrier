<?php

namespace formcrier\craft\migrations;

use craft\db\Migration;
use formcrier\craft\records\SendRecord;

/**
 * 1.1.0 remembers the form plugin's own id for each send, so a submission raised twice
 * (Formie does after a payment) is sent once. Installs from 1.0.0 don't have the column.
 */
class m261211_120000_add_send_external_id extends Migration
{
    public function safeUp(): bool
    {
        if (!$this->db->columnExists(SendRecord::TABLE, 'externalId')) {
            $this->addColumn(SendRecord::TABLE, 'externalId', $this->string(64)->after('plugin'));
            $this->createIndex(null, SendRecord::TABLE, ['plugin', 'externalId']);
        }

        return true;
    }

    public function safeDown(): bool
    {
        if ($this->db->columnExists(SendRecord::TABLE, 'externalId')) {
            $this->dropColumn(SendRecord::TABLE, 'externalId');
        }

        return true;
    }
}
