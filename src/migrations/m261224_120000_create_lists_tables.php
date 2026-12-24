<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Adds the lists tables to sites that installed the plugin before 1.3.0.
 */
class m261224_120000_create_lists_tables extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable(Table::LISTS, [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->createIndex(null, Table::LISTS, ['name'], true);

        $this->createTable(Table::LISTS_SUBSCRIBERS, [
            'listId' => $this->integer()->notNull(),
            'subscriberId' => $this->integer()->notNull(),
            'PRIMARY KEY([[listId]], [[subscriberId]])',
        ]);

        $this->createIndex(null, Table::LISTS_SUBSCRIBERS, ['subscriberId']);
        $this->addForeignKey(null, Table::LISTS_SUBSCRIBERS, ['listId'], Table::LISTS, ['id'], 'CASCADE');
        $this->addForeignKey(null, Table::LISTS_SUBSCRIBERS, ['subscriberId'], Table::SUBSCRIBERS, ['id'], 'CASCADE');

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Table::LISTS_SUBSCRIBERS);
        $this->dropTableIfExists(Table::LISTS);

        return true;
    }
}
