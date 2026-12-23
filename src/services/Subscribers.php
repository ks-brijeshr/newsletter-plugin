<?php

namespace local\newsletterplugin\services;

use craft\db\Query;
use craft\helpers\Db;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\models\Subscriber;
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
     * One page of subscribers, newest first.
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

    public function getSubscriberById(int $id): ?Subscriber
    {
        $row = $this->createQuery()->where(['id' => $id])->one();

        return $row ? new Subscriber($row) : null;
    }

    /**
     * Saves a new or existing subscriber.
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
        $record->save(false);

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
