<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Adds an index for the unsubscribe links to sites that installed the plugin before 1.4.0.
 */
class m261225_120000_index_subscriber_uids extends Migration
{
    public function safeUp(): bool
    {
        $this->createIndex(null, Table::SUBSCRIBERS, ['uid'], true);

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropIndexIfExists(Table::SUBSCRIBERS, ['uid'], true);

        return true;
    }
}
