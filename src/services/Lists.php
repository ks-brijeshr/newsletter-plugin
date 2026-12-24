<?php

namespace local\newsletterplugin\services;

use craft\db\Query;
use craft\helpers\Db;
use local\newsletterplugin\db\Table;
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
     * Puts a subscriber on exactly these lists, and takes them off all others.
     *
     * Call it inside a transaction, so a failure can't leave the subscriber on no list.
     *
     * @param int[] $listIds
     */
    public function saveSubscriberLists(int $subscriberId, array $listIds): void
    {
        Db::delete(Table::LISTS_SUBSCRIBERS, ['subscriberId' => $subscriberId]);

        Db::batchInsert(
            Table::LISTS_SUBSCRIBERS,
            ['listId', 'subscriberId'],
            array_map(fn(int $listId) => [$listId, $subscriberId], $listIds),
        );
    }

    private function createQuery(): Query
    {
        return (new Query())
            ->select([
                'lists.id',
                'lists.name',
                'lists.dateCreated',
                'subscriberCount' => 'COUNT([[members.subscriberId]])',
            ])
            ->from(['lists' => Table::LISTS])
            // A left join, so a list without subscribers is included too.
            ->leftJoin(['members' => Table::LISTS_SUBSCRIBERS], '[[members.listId]] = [[lists.id]]')
            ->groupBy(['lists.id']);
    }
}
