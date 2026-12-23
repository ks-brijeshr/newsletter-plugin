<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Adds the subscribers table to sites that installed the plugin before 1.1.0.
 */
class m261223_120000_create_subscribers_table extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable(Table::SUBSCRIBERS, [
            'id' => $this->primaryKey(),
            'email' => $this->string()->notNull(),
            'firstName' => $this->string(),
            'lastName' => $this->string(),
            'phone' => $this->string(50),
            'status' => $this->string(20)->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->createIndex(null, Table::SUBSCRIBERS, ['email'], true);

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Table::SUBSCRIBERS);

        return true;
    }
}
