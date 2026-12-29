<?php

namespace local\newsletterplugin\services;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\models\SubscriberFilter;
use local\newsletterplugin\models\SubscriberList;
use local\newsletterplugin\Plugin;
use local\newsletterplugin\records\SubscriberRecord;
use yii\base\Component;
use yii\base\InvalidArgumentException;
use yii\db\IntegrityException;
use yii\web\ForbiddenHttpException;

/**
 * Reads and writes subscribers. All database code for them is here, so the control
 * panel, the subscribe form, the CSV import and other code all share the same rules.
 */
class Subscribers extends Component
{
    /**
     * Subscribers, newest first. Their lists are not loaded.
     *
     * @param int|null $limit null returns every subscriber
     * @return Subscriber[]
     */
    public function getSubscribers(int $offset = 0, ?int $limit = null, ?SubscriberFilter $filter = null): array
    {
        $rows = $this->createQuery($filter)
            // The ID decides the order when several were added in the same second.
            ->orderBy(['subscribers.dateCreated' => SORT_DESC, 'subscribers.id' => SORT_DESC])
            ->offset($offset)
            ->limit($limit)
            ->all();

        return array_map(fn(array $row) => new Subscriber($row), $rows);
    }

    public function getTotalSubscribers(?SubscriberFilter $filter = null): int
    {
        return (int)$this->createQuery($filter)->count();
    }

    /** The subscribers that match a filter, as a query for code that needs more than the methods above. */
    public function createQuery(?SubscriberFilter $filter = null): Query
    {
        $query = (new Query())
            ->select([
                'subscribers.id',
                'subscribers.uid',
                'subscribers.email',
                'subscribers.firstName',
                'subscribers.lastName',
                'subscribers.phone',
                'subscribers.status',
                'subscribers.dateCreated',
                'subscribers.dateUpdated',
            ])
            ->from(['subscribers' => Table::SUBSCRIBERS]);

        // Yii leaves out a part that is null.
        $query->filterWhere(['subscribers.status' => $filter?->status]);

        if ($filter?->listId !== null) {
            $query->andWhere(['subscribers.id' => Plugin::getInstance()->getLists()->createMemberIdsQuery($filter->listId)]);
        }

        if ($filter?->segment !== null) {
            $query->andWhere(Plugin::getInstance()->getSegments()->createSql($filter->segment));
        }

        if ($filter?->emailStart !== null) {
            // Without the backslashes, "_" and "%" would match any letter.
            $start = addcslashes(mb_strtolower(trim($filter->emailStart)), '\\%_');
            $query->andWhere(['like', 'subscribers.email', "$start%", false]);
        }

        return $query;
    }

    /** One subscriber, together with the lists they are on. */
    public function getSubscriberById(int $id): ?Subscriber
    {
        return $this->findSubscriber(['subscribers.id' => $id]);
    }

    /** Like getSubscriberById(), but finds the person by their email. */
    public function getSubscriberByEmail(string $email): ?Subscriber
    {
        // Emails are saved trimmed and in lowercase. See the rules in Subscriber.
        return $this->findSubscriber(['subscribers.email' => mb_strtolower(trim($email))]);
    }

    /** Like getSubscriberById(), but finds the person by the UID in their unsubscribe link. */
    public function getSubscriberByUid(string $uid): ?Subscriber
    {
        return $this->findSubscriber(['subscribers.uid' => $uid]);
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
        try {
            Craft::$app->getDb()->transaction(function() use ($record, $subscriber) {
                $record->save(false);

                if ($subscriber->listIds !== null) {
                    Plugin::getInstance()->getLists()->saveSubscriberLists($record->id, $subscriber->listIds);
                }
            });
        } catch (IntegrityException $e) {
            // After the check above, another request saved the same email or deleted a list.
            // Checking again finds the reason, so the person sees it instead of an error page.
            $subscriber->validate();

            if ($subscriber->hasErrors()) {
                return false;
            }

            throw $e;
        }

        $subscriber->id = $record->id;
        $subscriber->uid = $record->uid;

        return true;
    }

    /**
     * Puts someone on a list, and creates the subscriber if the email is new.
     *
     * This is the method for code outside the plugin, for example when a user
     * finishes a course. No controller runs before it, so it checks the edition itself.
     *
     * Every problem is thrown, not returned. A caller that ignores the result
     * must not lose a subscriber without anyone noticing.
     *
     * @throws ForbiddenHttpException if the edition doesn't include subscribers or lists
     * @throws InvalidArgumentException if the list doesn't exist or the email isn't valid
     */
    public function addToList(string $email, string $listName): void
    {
        $plugin = Plugin::getInstance();
        $plugin->getFeatures()->requireEnabled(Feature::SUBSCRIBERS);
        $plugin->getFeatures()->requireEnabled(Feature::LISTS);

        // A missing list isn't created. A typo would make a new list, and Lite allows only a few.
        $list = $plugin->getLists()->getListByName($listName)
            ?? throw new InvalidArgumentException("No list exists with the name “{$listName}”.");

        $new = new Subscriber(['email' => $email]);
        $subscriber = $this->findOrCreate($new)
            ?? throw new InvalidArgumentException("Couldn’t add “{$email}”. " . implode(' ', $new->getErrorSummary(true)));

        // Only the list is added. Someone who unsubscribed stays unsubscribed.
        $plugin->getLists()->addSubscriberToList($subscriber->id, $list->id);
    }

    /**
     * Puts someone on a list who filled in the subscribe form.
     *
     * The name of an existing subscriber isn't changed, because anyone can type
     * someone else's email into the form.
     *
     * @param Subscriber $new What was typed into the form
     * @return bool false if it didn't work. The reasons are in $new->getErrors().
     */
    public function subscribe(Subscriber $new, SubscriberList $list): bool
    {
        $new->status = $list->doubleOptIn ? Subscriber::STATUS_PENDING : Subscriber::STATUS_SUBSCRIBED;
        $subscriber = $this->findOrCreate($new);

        if ($subscriber === null) {
            return false;
        }

        $plugin = Plugin::getInstance();
        $plugin->getLists()->addSubscriberToList($subscriber->id, $list->id);

        // Subscribed people have nothing to confirm. Bounced and suppressed people stay as they are.
        if (!in_array($subscriber->status, [Subscriber::STATUS_PENDING, Subscriber::STATUS_UNSUBSCRIBED], true)) {
            return true;
        }

        if (!$list->doubleOptIn) {
            // Unlike addToList(), here the person asks for the emails, so they get them again.
            $this->confirm($subscriber->id);
            return true;
        }

        // The status changes only when they confirm. Someone else may have typed their email.
        if (!$plugin->getEmails()->sendConfirmation($subscriber)) {
            $new->addError('email', Craft::t('newsletter-plugin', 'We couldn’t send you the email to confirm your address. Please try again later.'));
            return false;
        }

        return true;
    }

    /** Subscribes someone who asked for it, such as with the link in the confirmation email. */
    public function confirm(int $id): void
    {
        $this->updateStatus($id, Subscriber::STATUS_SUBSCRIBED);
    }

    /** Stops all campaigns for someone. They stay on their lists. */
    public function unsubscribe(int $id): void
    {
        $this->updateStatus($id, Subscriber::STATUS_UNSUBSCRIBED);
    }

    /** Returns false if there was nothing to delete. */
    public function deleteSubscriberById(int $id): bool
    {
        return Db::delete(Table::SUBSCRIBERS, ['id' => $id]) > 0;
    }

    /**
     * Finds the subscriber with this email, or saves the given one if the email is new.
     *
     * @return Subscriber|null null if the details aren't valid. The reasons are in $new->getErrors().
     */
    private function findOrCreate(Subscriber $new): ?Subscriber
    {
        $email = $new->email ?? '';
        $existing = $this->getSubscriberByEmail($email);

        if ($existing !== null) {
            return $existing;
        }

        if ($this->saveSubscriber($new)) {
            return $new;
        }

        // Another request may have created the same person at the same moment.
        return $this->getSubscriberByEmail($email);
    }

    /**
     * Changes the status because the person asked for it.
     *
     * This doesn't use saveSubscriber(), so no validation rule can ever keep someone
     * from unsubscribing.
     */
    private function updateStatus(int $id, string $status): void
    {
        Db::update(Table::SUBSCRIBERS, ['status' => $status], [
            'and',
            ['id' => $id],
            // Only an admin can unblock someone an admin blocked.
            ['not', ['status' => Subscriber::STATUS_SUPPRESSED]],
        ]);
    }

    private function findSubscriber(array $condition): ?Subscriber
    {
        $row = $this->createQuery()->where($condition)->one();

        if (!$row) {
            return null;
        }

        $subscriber = new Subscriber($row);
        $subscriber->listIds = Plugin::getInstance()->getLists()->getListIdsBySubscriberId($subscriber->id);

        return $subscriber;
    }
}
