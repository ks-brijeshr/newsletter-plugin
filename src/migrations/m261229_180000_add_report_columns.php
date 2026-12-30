<?php

namespace local\newsletterplugin\migrations;

use craft\db\Migration;
use local\newsletterplugin\db\Table;
use yii\db\Expression;

/**
 * Adds what the reports need to sites that installed the plugin before 1.9.0.
 */
class m261229_180000_add_report_columns extends Migration
{
    public function safeUp(): bool
    {
        $this->addColumn(Table::CAMPAIGNS, 'dateStarted', $this->dateTime()->after('status'));
        // Older campaigns only know when they were finished. That is close enough,
        // and without a time the reports couldn't sort and filter them.
        $this->update(
            Table::CAMPAIGNS,
            ['dateStarted' => new Expression('COALESCE([[dateSent]], [[dateUpdated]])')],
            ['not', ['status' => 'draft']],
            updateTimestamp: false,
        );

        $this->addColumn(Table::RECIPIENTS, 'hasUnsubscribed', $this->boolean()->notNull()->defaultValue(false));

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropColumn(Table::RECIPIENTS, 'hasUnsubscribed');
        $this->dropColumn(Table::CAMPAIGNS, 'dateStarted');

        return true;
    }
}
