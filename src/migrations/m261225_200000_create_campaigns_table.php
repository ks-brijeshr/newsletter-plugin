<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Adds the campaigns table to sites that installed the plugin before 1.6.0.
 */
class m261225_200000_create_campaigns_table extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable(Table::CAMPAIGNS, [
            'id' => $this->primaryKey(),
            'listId' => $this->integer(),
            'name' => $this->string()->notNull(),
            'subject' => $this->text(),
            'body' => $this->mediumText(),
            'status' => $this->string(20)->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->addForeignKey(null, Table::CAMPAIGNS, ['listId'], Table::LISTS, ['id'], 'SET NULL');

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Table::CAMPAIGNS);

        return true;
    }
}
