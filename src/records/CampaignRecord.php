<?php

namespace local\newsletterplugin\records;

use craft\db\ActiveRecord;
use local\newsletterplugin\db\Table;

/**
 * One row of the campaigns table. Only the Campaigns service uses it;
 * the rest of the code works with the Campaign model.
 *
 * @property int $id
 * @property int|null $listId
 * @property int|null $segmentId
 * @property string $name
 * @property string|null $subject
 * @property string|null $body
 * @property string $status
 */
class CampaignRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return Table::CAMPAIGNS;
    }
}
