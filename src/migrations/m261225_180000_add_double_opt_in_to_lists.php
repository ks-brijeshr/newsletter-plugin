<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;

/**
 * Adds the double opt-in switch to sites that installed the plugin before 1.5.0.
 */
class m261225_180000_add_double_opt_in_to_lists extends Migration
{
    public function safeUp(): bool
    {
        // Off, so the forms of existing lists keep working as before.
        $this->addColumn(Table::LISTS, 'doubleOptIn', $this->boolean()->notNull()->defaultValue(false)->after('name'));

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropColumn(Table::LISTS, 'doubleOptIn');

        return true;
    }
}
