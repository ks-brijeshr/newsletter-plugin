<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Adds segments to sites that installed the plugin before 1.8.0.
 */
class m261229_120000_add_segments extends Migration
{
    public function safeUp(): bool
    {
        $this->createTable(Table::SEGMENTS, [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'matchType' => $this->string(10)->notNull(),
            'conditions' => $this->text()->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->createIndex(null, Table::SEGMENTS, ['name'], true);

        $this->addColumn(Table::CAMPAIGNS, 'segmentId', $this->integer()->after('listId'));
        $this->addForeignKey(null, Table::CAMPAIGNS, ['segmentId'], Table::SEGMENTS, ['id'], 'SET NULL');

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropForeignKeyIfExists(Table::CAMPAIGNS, ['segmentId']);
        $this->dropColumn(Table::CAMPAIGNS, 'segmentId');
        $this->dropTableIfExists(Table::SEGMENTS);

        return true;
    }
}
