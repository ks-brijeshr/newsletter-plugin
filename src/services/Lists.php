<?php

namespace local\newsletterplugin\services;

use craft\db\Query;
use craft\helpers\Db;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\models\SubscriberList;
use local\newsletterplugin\records\SubscriberListRecord;
use yii\base\Component;
use yii\base\InvalidArgumentException;

/**
 * Reads and writes lists, and which subscribers are on them.
 */
class Lists extends Component
{
    /**
     * Lists in alphabetical order, each with its number of subscribers.
     *
     * @param int|null $limit null returns every list
     * @return SubscriberList[]
     */
    public function getLists(int $offset = 0, ?int $limit = null): array
    {
        $rows = $this->createQuery()
            ->orderBy(['lists.name' => SORT_ASC])
            ->offset($offset)
            ->limit($limit)
            ->all();

        return array_map(fn(array $row) => new SubscriberList($row), $rows);
    }

    public function getTotalLists(): int
    {
        return (int)(new Query())->from(Table::LISTS)->count();
    }

    public function getListById(int $id): ?SubscriberList
    {
        $row = $this->createQuery()->where(['lists.id' => $id])->one();

        return $row ? new SubscriberList($row) : null;
    }

    /** The UID is the list's public ID. It can't be guessed, unlike the ID. */
    public function getListByUid(string $uid): ?SubscriberList
    {
        $row = $this->createQuery()->where(['lists.uid' => $uid])->one();

        return $row ? new SubscriberList($row) : null;
    }

    public function getListByName(string $name): ?SubscriberList
    {
        $row = $this->createQuery()->where(['lists.name' => trim($name)])->one();

        return $row ? new SubscriberList($row) : null;
    }

    /**
     * Saves a new or existing list.
     *
     * @return bool false if the details aren't valid. The reasons are in $list->getErrors().
     * @throws InvalidArgumentException if the list was deleted in the meantime
     */
    public function saveList(SubscriberList $list): bool
    {
        if (!$list->validate()) {
            return false;
        }

        $record = $list->id ? SubscriberListRecord::findOne($list->id) : new SubscriberListRecord();

        if ($record === null) {
            throw new InvalidArgumentException("No list exists with the ID $list->id.");
        }

        $record->name = $list->name;
        $record->doubleOptIn = $list->doubleOptIn;
        $record->save(false);

        $list->id = $record->id;

        return true;
    }

    /**
     * Deletes a list. Its subscribers are kept; they only leave the list.
     *
     * @return bool false if there was nothing to delete
     */
    public function deleteListById(int $id): bool
    {
        return Db::delete(Table::LISTS, ['id' => $id]) > 0;
    }

    /**
     * How many people would get a campaign that is sent to each list now.
     *
     * @return array<int, int> Numbers by list ID. A list where nobody is subscribed isn't included.
     */
    public function getSubscribedCounts(): array
    {
        $counts = (new Query())
            ->select(['members.listId', 'COUNT(*)'])
            ->from(['members' => Table::LISTS_SUBSCRIBERS])
            ->innerJoin(['subscribers' => Table::SUBSCRIBERS], '[[subscribers.id]] = [[members.subscriberId]]')
            ->where(['subscribers.status' => Subscriber::STATUS_SUBSCRIBED])
            ->groupBy(['members.listId'])
            ->pairs();

        return array_map('intval', $counts);
    }

    /** The IDs of everyone on a list, as a part of another query. */
    public function createMemberIdsQuery(int $listId): Query
    {
        return (new Query())
            ->select(['subscriberId'])
            ->from(Table::LISTS_SUBSCRIBERS)
            ->where(['listId' => $listId]);
    }

    /**
     * The lists a subscriber is on.
     *
     * @return int[]
     */
    public function getListIdsBySubscriberId(int $subscriberId): array
    {
        $listIds = (new Query())
            ->select(['listId'])
            ->from(Table::LISTS_SUBSCRIBERS)
            ->where(['subscriberId' => $subscriberId])
            ->column();

        return array_map('intval', $listIds);
    }

    /**
     * The list names of all subscribers at once. An export needs them for
     * everyone, and one query is much faster than one for each subscriber.
     *
     * @return array<int, string[]> Names by subscriber ID. Someone on no list isn't included.
     */
    public function getListNamesBySubscriber(): array
    {
        $rows = (new Query())
            ->select(['members.subscriberId', 'lists.name'])
            ->from(['members' => Table::LISTS_SUBSCRIBERS])
            ->innerJoin(['lists' => Table::LISTS], '[[lists.id]] = [[members.listId]]')
            ->orderBy(['lists.name' => SORT_ASC])
            ->all();

        $namesBySubscriber = [];

        foreach ($rows as $row) {
            $namesBySubscriber[$row['subscriberId']][] = $row['name'];
        }

        return $namesBySubscriber;
    }

    /**
     * Puts a subscriber on exactly these lists, and takes them off all others.
     *
     * Call it inside a transaction, so a failure can't leave the subscriber on no list.
     *
     * @param int[] $listIds
     */
    public function saveSubscriberLists(int $subscriberId, array $listIds): void
    {
        $currentIds = $this->getListIdsBySubscriberId($subscriberId);
        $removedIds = array_diff($currentIds, $listIds);
        $addedIds = array_diff($listIds, $currentIds);

        // Without this check, MySQL locks part of the table even when there is nothing
        // to delete, and two new subscribers saved at the same moment block each other.
        if ($removedIds) {
            Db::delete(Table::LISTS_SUBSCRIBERS, ['subscriberId' => $subscriberId, 'listId' => $removedIds]);
        }

        Db::batchInsert(
            Table::LISTS_SUBSCRIBERS,
            ['listId', 'subscriberId'],
            array_map(fn(int $listId) => [$listId, $subscriberId], $addedIds),
        );
    }

    /**
     * Puts a subscriber on one more list. Does nothing if they are already on it.
     *
     * Unlike saveSubscriberLists(), it never takes anyone off a list, so two calls
     * at the same moment can't undo each other.
     */
    public function addSubscriberToList(int $subscriberId, int $listId): void
    {
        Db::upsert(Table::LISTS_SUBSCRIBERS, ['listId' => $listId, 'subscriberId' => $subscriberId], false);
    }

    private function createQuery(): Query
    {
        return (new Query())
            ->select([
                'lists.id',
                'lists.name',
                'lists.doubleOptIn',
                'lists.dateCreated',
                'lists.uid',
                'subscriberCount' => 'COUNT([[members.subscriberId]])',
            ])
            ->from(['lists' => Table::LISTS])
            // A left join, so a list without subscribers is included too.
            ->leftJoin(['members' => Table::LISTS_SUBSCRIBERS], '[[members.listId]] = [[lists.id]]')
            ->groupBy(['lists.id']);
    }
}
