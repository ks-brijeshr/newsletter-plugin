<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Adds the payments table to sites that installed the plugin before 1.2.0.
 */
class m261223_180000_create_payments_table extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable(Table::PAYMENTS, [
            'id' => $this->primaryKey(),
            'orderId' => $this->string(36)->notNull(),
            'captureId' => $this->string(36),
            'status' => $this->string(20)->notNull(),
            'amount' => $this->decimal(10, 2)->notNull(),
            'currency' => $this->char(3)->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->createIndex(null, Table::PAYMENTS, ['orderId'], true);

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Table::PAYMENTS);

        return true;
    }
}
