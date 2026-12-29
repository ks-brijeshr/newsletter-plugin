<?php

namespace local\newsletterplugin\records;

use craft\db\ActiveRecord;
use local\newsletterplugin\db\Table;

/**
 * One row of the segments table. Only the Segments service uses it;
 * the rest of the code works with the Segment model.
 *
 * @property int $id
 * @property string $name
 * @property string $matchType
 * @property string $conditions JSON
 */
class SegmentRecord extends ActiveRecord
{
    public static function tableName(): string
    {
        return Table::SEGMENTS;
    }
}
