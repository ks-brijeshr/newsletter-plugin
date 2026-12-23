<?php

namespace local\newsletterplugin\records;

use craft\db\ActiveRecord;
use local\newsletterplugin\db\Table;

/**
 * One row of the subscribers table. Only the Subscribers service uses it;
 * the rest of the code works with the Subscriber model.
 *
 * @property int $id
 * @property string $email
 * @property string|null $firstName
 * @property string|null $lastName
 * @property string|null $phone
 * @property string $status
 */
class SubscriberRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return Table::SUBSCRIBERS;
    }
}
