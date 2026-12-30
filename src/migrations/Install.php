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
        // Right after a campaign, many people and mail programs open their unsubscribe link.
        $this->createIndex(null, Table::SUBSCRIBERS, ['uid'], true);

        $this->createTable(Table::LISTS, [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'doubleOptIn' => $this->boolean()->notNull()->defaultValue(false),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->createIndex(null, Table::LISTS, ['name'], true);

        // One row for each subscriber on each list. The primary key stops
        // the same person from being on a list twice.
        $this->createTable(Table::LISTS_SUBSCRIBERS, [
            'listId' => $this->integer()->notNull(),
            'subscriberId' => $this->integer()->notNull(),
            'PRIMARY KEY([[listId]], [[subscriberId]])',
        ]);

        $this->createIndex(null, Table::LISTS_SUBSCRIBERS, ['subscriberId']);

        // CASCADE: deleting a list or a subscriber also deletes these rows.
        $this->addForeignKey(null, Table::LISTS_SUBSCRIBERS, ['listId'], Table::LISTS, ['id'], 'CASCADE');
        $this->addForeignKey(null, Table::LISTS_SUBSCRIBERS, ['subscriberId'], Table::SUBSCRIBERS, ['id'], 'CASCADE');

        $this->createTable(Table::SEGMENTS, [
            'id' => $this->primaryKey(),
            'name' => $this->string()->notNull(),
            'matchType' => $this->string(10)->notNull(),
            // As JSON, because a segment's conditions are always read and saved together.
            'conditions' => $this->text()->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->createIndex(null, Table::SEGMENTS, ['name'], true);

        $this->createTable(Table::CAMPAIGNS, [
            'id' => $this->primaryKey(),
            // A campaign goes to a list or to a segment, never to both.
            'listId' => $this->integer(),
            'segmentId' => $this->integer(),
            'name' => $this->string()->notNull(),
            // Not string(), because an emoji is saved as a code with 9 characters.
            'subject' => $this->text(),
            'body' => $this->mediumText(),
            'status' => $this->string(20)->notNull(),
            'dateStarted' => $this->dateTime(),
            'dateSent' => $this->dateTime(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        // SET NULL: deleting a list or a segment keeps its campaigns.
        $this->addForeignKey(null, Table::CAMPAIGNS, ['listId'], Table::LISTS, ['id'], 'SET NULL');
        $this->addForeignKey(null, Table::CAMPAIGNS, ['segmentId'], Table::SEGMENTS, ['id'], 'SET NULL');

        $this->createTable(Table::RECIPIENTS, [
            'id' => $this->primaryKey(),
            'campaignId' => $this->integer()->notNull(),
            'subscriberId' => $this->integer(),
            'status' => $this->string(20)->notNull(),
            // Not a status, because the person still counts as sent.
            'hasUnsubscribed' => $this->boolean()->notNull()->defaultValue(false),
        ]);

        // The same person can't get a campaign twice, even if something goes wrong in the code.
        $this->createIndex(null, Table::RECIPIENTS, ['campaignId', 'subscriberId'], true);
        // Finds the next person to send to, also on a long list.
        $this->createIndex(null, Table::RECIPIENTS, ['campaignId', 'status']);

        $this->addForeignKey(null, Table::RECIPIENTS, ['campaignId'], Table::CAMPAIGNS, ['id'], 'CASCADE');
        // SET NULL: deleting a subscriber keeps the number of emails that were sent.
        $this->addForeignKey(null, Table::RECIPIENTS, ['subscriberId'], Table::SUBSCRIBERS, ['id'], 'SET NULL');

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

        // One PayPal order can be saved, and so counted, only once.
        $this->createIndex(null, Table::PAYMENTS, ['orderId'], true);

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists(Table::PAYMENTS);
        // First the tables that point to others, then the tables they point to.
        $this->dropTableIfExists(Table::RECIPIENTS);
        $this->dropTableIfExists(Table::CAMPAIGNS);
        $this->dropTableIfExists(Table::SEGMENTS);
        $this->dropTableIfExists(Table::LISTS_SUBSCRIBERS);
        $this->dropTableIfExists(Table::LISTS);
        $this->dropTableIfExists(Table::SUBSCRIBERS);

        return true;
    }
}
