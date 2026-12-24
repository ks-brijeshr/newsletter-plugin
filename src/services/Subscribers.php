<?php

namespace local\newsletterplugin\services;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\Plugin;
use local\newsletterplugin\records\SubscriberRecord;
use yii\base\Component;
use yii\base\InvalidArgumentException;

/**
 * Reads and writes subscribers. All database code for them is here, so the
 * control panel now, and the subscribe form and CSV import later, share the same rules.
 */
class Subscribers extends Component
{
    /**
     * One page of subscribers, newest first. Their lists are not loaded.
     *
     * @return Subscriber[]
     */
    public function getSubscribers(int $offset, int $limit): array
    {
        $rows = $this->createQuery()
            // The ID decides the order when several were added in the same second.
            ->orderBy(['dateCreated' => SORT_DESC, 'id' => SORT_DESC])
            ->offset($offset)
            ->limit($limit)
            ->all();

        return array_map(fn(array $row) => new Subscriber($row), $rows);
    }

    public function getTotalSubscribers(): int
    {
        return (int)$this->createQuery()->count();
    }

    /** One subscriber, together with the lists they are on. */
    public function getSubscriberById(int $id): ?Subscriber
    {
        $row = $this->createQuery()->where(['id' => $id])->one();

        if (!$row) {
            return null;
        }

        $subscriber = new Subscriber($row);
        $subscriber->listIds = Plugin::getInstance()->getLists()->getListIdsBySubscriberId($id);

        return $subscriber;
    }

    /**
     * Saves a new or existing subscriber, and their lists if $subscriber->listIds is set.
     *
     * @return bool false if the details aren't valid. The reasons are in $subscriber->getErrors().
     * @throws InvalidArgumentException if the subscriber was deleted in the meantime
     */
    public function saveSubscriber(Subscriber $subscriber): bool
    {
        if (!$subscriber->validate()) {
            return false;
        }

        $record = $subscriber->id ? SubscriberRecord::findOne($subscriber->id) : new SubscriberRecord();

        if ($record === null) {
            throw new InvalidArgumentException("No subscriber exists with the ID $subscriber->id.");
        }

        $record->email = $subscriber->email;
        $record->firstName = $subscriber->firstName;
        $record->lastName = $subscriber->lastName;
        $record->phone = $subscriber->phone;
        $record->status = $subscriber->status;

        // Both are saved or neither is.
        Craft::$app->getDb()->transaction(function() use ($record, $subscriber) {
            $record->save(false);

            if ($subscriber->listIds !== null) {
                Plugin::getInstance()->getLists()->saveSubscriberLists($record->id, $subscriber->listIds);
            }
        });

        $subscriber->id = $record->id;

        return true;
    }

    /** Returns false if there was nothing to delete. */
    public function deleteSubscriberById(int $id): bool
    {
        return Db::delete(Table::SUBSCRIBERS, ['id' => $id]) > 0;
    }

    private function createQuery(): Query
    {
        return (new Query())
            ->select(['id', 'email', 'firstName', 'lastName', 'phone', 'status', 'dateCreated'])
            ->from(Table::SUBSCRIBERS);
    }
}
