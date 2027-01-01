<?php

namespace local\newsletterplugin\services;

use craft\db\Query;
use craft\helpers\ChartHelper;
use craft\helpers\Db;
use DateTime;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\models\CampaignReport;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\Plugin;
use yii\base\Component;
use yii\base\InvalidArgumentException;

/**
 * Counts what the dashboard shows. It only reads, so opening the page changes nothing.
 *
 * All times are in the site's time zone, like everywhere else in the control panel.
 */
class Dashboard extends Component
{
    public const LAST_24_HOURS = 'last24Hours';
    public const LAST_7_DAYS = 'last7Days';
    public const LAST_30_DAYS = 'last30Days';

    /** The times to choose from above the graph. The graph has one dot for every hour or day. */
    public const RANGES = [
        self::LAST_24_HOURS => ['label' => 'Last 24 hours', 'unit' => 'hour', 'dots' => 24],
        self::LAST_7_DAYS => ['label' => 'Last 7 days', 'unit' => 'day', 'dots' => 7],
        self::LAST_30_DAYS => ['label' => 'Last 30 days', 'unit' => 'day', 'dots' => 30],
    ];

    /**
     * The total also has the people who are in none of the other numbers, such as Pending.
     *
     * @return array{total: int, subscribed: int, unsubscribed: int, newToday: int}
     */
    public function getSubscriberCounts(): array
    {
        $people = (new Query())
            ->select(['status', 'COUNT(*)'])
            ->from(Table::SUBSCRIBERS)
            ->groupBy(['status'])
            ->pairs();

        $newToday = (new Query())
            ->from(Table::SUBSCRIBERS)
            ->where(['>=', 'dateCreated', Db::prepareDateForDb(new DateTime('today'))])
            ->count();

        return [
            'total' => (int)array_sum($people),
            'subscribed' => (int)($people[Subscriber::STATUS_SUBSCRIBED] ?? 0),
            'unsubscribed' => (int)($people[Subscriber::STATUS_UNSUBSCRIBED] ?? 0),
            'newToday' => (int)$newToday,
        ];
    }

    /**
     * How many subscribers were added in every hour or day, in the format of Craft's own graphs.
     *
     * @param string $range One of the keys in RANGES
     * @return array{columns: array, rows: array}
     * @throws InvalidArgumentException
     */
    public function getNewSubscribers(string $range): array
    {
        ['unit' => $unit, 'dots' => $dots] = self::RANGES[$range]
            ?? throw new InvalidArgumentException("Unknown range: $range");

        // The last dot is the hour or day that isn't over yet.
        $end = $unit === 'hour'
            ? (new DateTime())->setTime((int)date('G') + 1, 0)
            : new DateTime('tomorrow');
        $start = (clone $end)->modify("-$dots $unit");

        return ChartHelper::getRunChartDataFromQuery(
            (new Query())->from(Table::SUBSCRIBERS),
            $start,
            $end,
            'dateCreated',
            'count',
            '*',
            ['intervalUnit' => $unit],
        );
    }

    /** The numbers of the campaign that was sent last, or null if none was sent yet. */
    public function getLastReport(): ?CampaignReport
    {
        $plugin = Plugin::getInstance();
        $campaigns = $plugin->getCampaigns()->getSentCampaigns(limit: 1);

        return $campaigns ? $plugin->getReports()->getReport($campaigns[0]) : null;
    }
}
