<?php

namespace local\newsletterplugin\services;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use craft\helpers\Queue;
use DateTime;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\jobs\SendCampaign;
use local\newsletterplugin\models\Campaign;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\models\SubscriberFilter;
use local\newsletterplugin\Plugin;
use yii\base\Component;
use yii\base\InvalidArgumentException;
use yii\db\Expression;

/**
 * Sends a campaign to everyone on its list or in its segment.
 *
 * start() first writes down who gets the campaign, in the recipients table. Then the
 * SendCampaign job sends the emails one by one and marks each person. So a job that
 * stops in the middle can continue later, and nobody gets the same campaign twice.
 */
class CampaignSender extends Component
{
    /** The status of one person in the recipients table. */
    public const WAITING = 'waiting';
    public const SENT = 'sent';
    public const FAILED = 'failed';

    /** Emails in one job. Craft's queue stops a job after 5 minutes. */
    private const BATCH_SIZE = 50;

    /** After this many, the mail server is the problem and not the addresses. */
    private const MAX_FAILURES_IN_A_ROW = 5;

    /**
     * Starts sending a saved draft. The emails go out in the background.
     *
     * @return bool false if it can't be sent. The reasons are in $campaign->getErrors().
     */
    public function start(Campaign $campaign): bool
    {
        $campaign->setScenario(Campaign::SCENARIO_SEND);

        if (!$campaign->validate()) {
            return false;
        }

        $filter = $this->createRecipientFilter($campaign);

        if (Plugin::getInstance()->getSubscribers()->getTotalSubscribers($filter) === 0) {
            $campaign->addError('listId', Craft::t('newsletter-plugin', 'Nobody in this list or segment has the status Subscribed.'));
            return false;
        }

        // Both are saved or neither is.
        $isStarted = Craft::$app->getDb()->transaction(function() use ($campaign, $filter) {
            // Only one request can turn the draft into "sending", even if two arrive together.
            $isChanged = Db::update(
                Table::CAMPAIGNS,
                ['status' => Campaign::STATUS_SENDING, 'dateStarted' => Db::prepareDateForDb(new DateTime())],
                ['id' => $campaign->id, 'status' => Campaign::STATUS_DRAFT],
            ) > 0;

            if ($isChanged) {
                $this->addRecipients($campaign->id, $filter);
            }

            return $isChanged;
        });

        if (!$isStarted) {
            $campaign->addError('status', Craft::t('newsletter-plugin', 'This campaign was already sent.'));
            return false;
        }

        $campaign->status = Campaign::STATUS_SENDING;
        Queue::push(new SendCampaign(['campaignId' => $campaign->id]));

        return true;
    }

    /**
     * Continues a campaign that stopped, or whose job is gone from Craft's queue.
     *
     * If its job is still running after all, the two share the people who are left, and
     * nobody gets the email twice.
     *
     * @return bool false if there is nothing to continue
     */
    public function resume(Campaign $campaign): bool
    {
        if (!$campaign->isSending() && !$campaign->isStopped()) {
            return false;
        }

        Db::update(
            Table::CAMPAIGNS,
            ['status' => Campaign::STATUS_SENDING],
            ['id' => $campaign->id, 'status' => Campaign::STATUS_STOPPED],
        );

        Queue::push(new SendCampaign(['campaignId' => $campaign->id]));

        return true;
    }

    /**
     * Sends the next emails of a campaign. Finishes it after the last one, or stops it if
     * the mail server doesn't work.
     *
     * @return bool Whether to call it again, because more people may be waiting
     */
    public function sendNextBatch(Campaign $campaign): bool
    {
        $failedInARow = [];

        for ($i = 0; $i < self::BATCH_SIZE; $i++) {
            $subscriber = $this->getNextSubscriber($campaign->id);

            if ($subscriber === null) {
                // On a short list, a broken mail server fails for everyone before the check below.
                if ($failedInARow && Plugin::getInstance()->getReports()->getReport($campaign)->sent === 0) {
                    $this->stop($campaign->id, $failedInARow);
                } else {
                    $this->finish($campaign->id);
                }

                return false;
            }

            // Marked before the email is sent. If the server crashes between the two, one
            // person misses the email. The other way round, they would get it twice.
            if (!$this->changeStatus($campaign->id, [$subscriber->id], self::WAITING, self::SENT)) {
                // Another job took this person a moment ago.
                continue;
            }

            if (Plugin::getInstance()->getEmails()->sendCampaign($campaign, $subscriber)) {
                $failedInARow = [];
                continue;
            }

            $this->changeStatus($campaign->id, [$subscriber->id], self::SENT, self::FAILED);
            $failedInARow[] = $subscriber->id;

            if (count($failedInARow) === self::MAX_FAILURES_IN_A_ROW) {
                $this->stop($campaign->id, $failedInARow);
                return false;
            }
        }

        return true;
    }

    /** The IDs of everyone who got a campaign, as a part of another query. */
    public function createReachedIdsQuery(int $campaignId): Query
    {
        return (new Query())
            ->select(['subscriberId'])
            ->from(Table::RECIPIENTS)
            ->where(['campaignId' => $campaignId, 'status' => self::SENT])
            // Deleted subscribers. With one null in the list, SQL's NOT IN finds nobody at all.
            ->andWhere(['not', ['subscriberId' => null]]);
    }

    /**
     * Who gets a campaign when it is sent now.
     *
     * A filter without a list and a segment would mean every subscriber, so both missing is an error.
     */
    private function createRecipientFilter(Campaign $campaign): SubscriberFilter
    {
        if ($campaign->segmentId === null) {
            return new SubscriberFilter(
                status: Subscriber::STATUS_SUBSCRIBED,
                listId: $campaign->listId ?? throw new InvalidArgumentException('The campaign has no list and no segment.'),
            );
        }

        return new SubscriberFilter(
            status: Subscriber::STATUS_SUBSCRIBED,
            segment: Plugin::getInstance()->getSegments()->getSegmentById($campaign->segmentId)
                ?? throw new InvalidArgumentException("No segment exists with the ID $campaign->segmentId."),
        );
    }

    /** Writes down everyone who gets the campaign. */
    private function addRecipients(int $campaignId, SubscriberFilter $filter): void
    {
        $recipients = Plugin::getInstance()->getSubscribers()->createQuery($filter)->select([
            'campaignId' => new Expression(':campaignId', [':campaignId' => $campaignId]),
            'subscriberId' => 'subscribers.id',
            'status' => new Expression(':waiting', [':waiting' => self::WAITING]),
        ]);

        // The database copies the rows itself, so a long list doesn't fill PHP's memory.
        Craft::$app->getDb()->createCommand()->insert(Table::RECIPIENTS, $recipients)->execute();
    }

    /** The next person to send to, or null if nobody is left. */
    private function getNextSubscriber(int $campaignId): ?Subscriber
    {
        $subscriberId = (new Query())
            ->select(['subscribers.id'])
            ->from(['recipients' => Table::RECIPIENTS])
            ->innerJoin(['subscribers' => Table::SUBSCRIBERS], '[[subscribers.id]] = [[recipients.subscriberId]]')
            ->where([
                'recipients.campaignId' => $campaignId,
                'recipients.status' => self::WAITING,
                // Checked again for every email, because people can unsubscribe while a campaign is sent.
                'subscribers.status' => Subscriber::STATUS_SUBSCRIBED,
            ])
            ->orderBy(['recipients.id' => SORT_ASC])
            ->scalar();

        return $subscriberId ? Plugin::getInstance()->getSubscribers()->getSubscriberById((int)$subscriberId) : null;
    }

    /**
     * Stops because of the mail server, and lets the people who just failed wait again.
     *
     * The job itself doesn't fail. Otherwise, Craft's Queue Manager would have a second
     * button to continue, and the failed job would stay there after using ours.
     *
     * @param int[] $failedIds
     */
    private function stop(int $campaignId, array $failedIds): void
    {
        $this->changeStatus($campaignId, $failedIds, self::FAILED, self::WAITING);

        Db::update(Table::CAMPAIGNS, ['status' => Campaign::STATUS_STOPPED], ['id' => $campaignId]);
        Craft::error("Stopped sending campaign $campaignId, because the mail server refused every email.", __METHOD__);
    }

    private function finish(int $campaignId): void
    {
        // Whoever is still waiting unsubscribed or was deleted after the sending started.
        Db::delete(Table::RECIPIENTS, ['campaignId' => $campaignId, 'status' => self::WAITING]);

        Db::update(
            Table::CAMPAIGNS,
            ['status' => Campaign::STATUS_SENT, 'dateSent' => Db::prepareDateForDb(new DateTime())],
            // "Stopped" only if two jobs were running and the other one just stopped.
            ['id' => $campaignId, 'status' => [Campaign::STATUS_SENDING, Campaign::STATUS_STOPPED]],
        );
    }

    /**
     * Changes the status of recipients, but only of those who have the status $from.
     *
     * @param int[] $subscriberIds
     * @return bool false if nobody had that status
     */
    private function changeStatus(int $campaignId, array $subscriberIds, string $from, string $to): bool
    {
        return Db::update(
            Table::RECIPIENTS,
            ['status' => $to],
            ['campaignId' => $campaignId, 'subscriberId' => $subscriberIds, 'status' => $from],
        ) > 0;
    }
}
