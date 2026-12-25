<?php

namespace local\newsletterplugin\records;

use craft\db\ActiveRecord;
use local\newsletterplugin\db\Table;

/**
 * One row of the lists table. Only the Lists service uses it;
 * the rest of the code works with the SubscriberList model.
 *
 * @property int $id
 * @property string $name
 * @property bool $doubleOptIn
 */
class SubscriberListRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return Table::LISTS;
    }
}
