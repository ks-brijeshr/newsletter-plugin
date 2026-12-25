<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Adds what is needed to send campaigns to sites that installed the plugin before 1.7.0.
 */
class m261225_230000_create_recipients_table extends Migration
{
    public function safeUp(): bool
    {
        $this->addColumn(Table::CAMPAIGNS, 'dateSent', $this->dateTime()->after('status'));

        $this->createTable(Table::RECIPIENTS, [
            'id' => $this->primaryKey(),
            'campaignId' => $this->integer()->notNull(),
            'subscriberId' => $this->integer(),
            'status' => $this->string(20)->notNull(),
        ]);

        $this->createIndex(null, Table::RECIPIENTS, ['campaignId', 'subscriberId'], true);
        $this->createIndex(null, Table::RECIPIENTS, ['campaignId', 'status']);
        $this->addForeignKey(null, Table::RECIPIENTS, ['campaignId'], Table::CAMPAIGNS, ['id'], 'CASCADE');
        $this->addForeignKey(null, Table::RECIPIENTS, ['subscriberId'], Table::SUBSCRIBERS, ['id'], 'SET NULL');

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Table::RECIPIENTS);
        $this->dropColumn(Table::CAMPAIGNS, 'dateSent');

        return true;
    }
}
