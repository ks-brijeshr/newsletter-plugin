<?php

namespace local\newsletterplugin\services;

use craft\db\Query;
use craft\helpers\Db;
use craft\helpers\Json;
use DateTime;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\models\Segment;
use local\newsletterplugin\models\SegmentCondition;
use local\newsletterplugin\Plugin;
use local\newsletterplugin\records\SegmentRecord;
use yii\base\Component;
use yii\base\InvalidArgumentException;

/**
 * Reads and writes segments, and turns their conditions into SQL.
 */
class Segments extends Component
{
    /**
     * Segments in alphabetical order.
     *
     * @param int|null $limit null returns every segment
     * @return Segment[]
     */
    public function getSegments(int $offset = 0, ?int $limit = null): array
    {
        $rows = $this->createQuery()
            ->orderBy(['name' => SORT_ASC])
            ->offset($offset)
            ->limit($limit)
            ->all();

        return array_map(fn(array $row) => $this->createSegment($row), $rows);
    }

    public function getTotalSegments(): int
    {
        return (int)$this->createQuery()->count();
    }

    public function getSegmentById(int $id): ?Segment
    {
        $row = $this->createQuery()->where(['id' => $id])->one();

        return $row ? $this->createSegment($row) : null;
    }

    /**
     * Saves a new or existing segment.
     *
     * @return bool false if the details aren't valid. The reasons are in $segment->getErrors().
     * @throws InvalidArgumentException if the segment was deleted in the meantime
     */
    public function saveSegment(Segment $segment): bool
    {
        if (!$segment->validate()) {
            return false;
        }

        $record = $segment->id ? SegmentRecord::findOne($segment->id) : new SegmentRecord();

        if ($record === null) {
            throw new InvalidArgumentException("No segment exists with the ID $segment->id.");
        }

        $record->name = $segment->name;
        $record->matchType = $segment->matchType;
        $record->conditions = Json::encode(array_map(fn(SegmentCondition $condition) => [
            'type' => $condition->type,
            'value' => $condition->value,
        ], $segment->conditions));
        $record->save(false);

        $segment->id = $record->id;

        return true;
    }

    /**
     * Deletes a segment. The people in it are kept.
     *
     * @return bool false if there was nothing to delete
     */
    public function deleteSegmentById(int $id): bool
    {
        return Db::delete(Table::SEGMENTS, ['id' => $id]) > 0;
    }

    /** The part of a query's WHERE that finds the people in a segment. The query must call its table "subscribers". */
    public function createSql(Segment $segment): array
    {
        return [
            $segment->matchType === Segment::MATCH_ANY ? 'or' : 'and',
            ...array_map(fn(SegmentCondition $condition) => $this->createConditionSql($condition), $segment->conditions),
        ];
    }

    private function createConditionSql(SegmentCondition $condition): array
    {
        $value = $condition->value;
        $plugin = Plugin::getInstance();

        return match ($condition->type) {
            SegmentCondition::ADDED_IN_LAST_DAYS => ['>=', 'subscribers.dateCreated', $this->prepareDate("-$value days")],
            // A date without a time is midnight, so this day itself belongs to "since" and not to "before".
            SegmentCondition::ADDED_BEFORE => ['<', 'subscribers.dateCreated', $this->prepareDate($value)],
            SegmentCondition::ADDED_SINCE => ['>=', 'subscribers.dateCreated', $this->prepareDate($value)],
            SegmentCondition::ON_LIST => ['subscribers.id' => $plugin->getLists()->createMemberIdsQuery((int)$value)],
            SegmentCondition::NOT_ON_LIST => ['not', ['subscribers.id' => $plugin->getLists()->createMemberIdsQuery((int)$value)]],
            SegmentCondition::GOT_CAMPAIGN => ['subscribers.id' => $plugin->getCampaignSender()->createReachedIdsQuery((int)$value)],
            SegmentCondition::DID_NOT_GET_CAMPAIGN => ['not', ['subscribers.id' => $plugin->getCampaignSender()->createReachedIdsQuery((int)$value)]],
            default => throw new InvalidArgumentException("Unknown condition: $condition->type"),
        };
    }

    /** The date is in the site's time zone, and the database saves UTC. */
    private function prepareDate(string $date): string
    {
        return Db::prepareDateForDb(new DateTime($date));
    }

    private function createSegment(array $row): Segment
    {
        $row['conditions'] = array_map(
            fn(array $condition) => new SegmentCondition($condition),
            Json::decode($row['conditions']),
        );

        return new Segment($row);
    }

    private function createQuery(): Query
    {
        return (new Query())
            ->select(['id', 'name', 'matchType', 'conditions', 'dateCreated'])
            ->from(Table::SEGMENTS);
    }
}
