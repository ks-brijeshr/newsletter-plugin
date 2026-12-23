<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Creates the plugin's tables on install and removes them on uninstall.
 *
 * This file always describes the latest tables. Sites that already have the
 * plugin don't run it; they get each change from its own migration file.
 */
class Install extends Migration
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

        // The form already rejects a duplicate email. This also stops two
        // requests that arrive at the same moment.
        $this->createIndex(null, Table::SUBSCRIBERS, ['email'], true);

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Table::SUBSCRIBERS);

        return true;
    }
}
