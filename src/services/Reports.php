<?php

namespace local\newsletterplugin\services;

use Craft;
use craft\db\Query;
use craft\helpers\Db;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\models\Campaign;
use local\newsletterplugin\models\CampaignFilter;
use local\newsletterplugin\models\CampaignReport;
use local\newsletterplugin\Plugin;
use yii\base\Component;

/**
 * Counts what happened to the emails of each campaign.
 *
 * CampaignSender writes the recipients table while it sends. This service reads it,
 * and adds who unsubscribed.
 */
class Reports extends Component
{
    /**
     * Reports of the campaigns that match a filter, last sent first.
     *
     * @param int|null $limit null returns every report
     * @return CampaignReport[]
     */
    public function getReports(CampaignFilter $filter, int $offset = 0, ?int $limit = null): array
    {
        return $this->createReports(Plugin::getInstance()->getCampaigns()->getSentCampaigns($filter, $offset, $limit));
    }

    public function getReport(Campaign $campaign): CampaignReport
    {
        return $this->createReports([$campaign])[0];
    }

    /**
     * Remembers that someone unsubscribed with the link in a campaign's email.
     *
     * It works in every edition, so the numbers are complete if reports are unlocked later.
     */
    public function addUnsubscribe(int $subscriberId, string $campaignUid): void
    {
        $campaignId = (new Query())->select(['id'])->from(Table::CAMPAIGNS)->where(['uid' => $campaignUid]);

        // Changes nothing if the campaign was deleted, or if someone edited the link.
        Db::update(
            Table::RECIPIENTS,
            ['hasUnsubscribed' => true],
            ['campaignId' => $campaignId, 'subscriberId' => $subscriberId],
        );
    }

    /**
     * The first row of the CSV file, in the same order as the values in getCsvRows().
     *
     * @return string[]
     */
    public function getCsvHeadings(): array
    {
        return [
            Craft::t('newsletter-plugin', 'Name'),
            Craft::t('newsletter-plugin', 'Status'),
            Craft::t('newsletter-plugin', 'Audience'),
            Craft::t('newsletter-plugin', 'Send time'),
            Craft::t('newsletter-plugin', 'Recipients'),
            Craft::t('newsletter-plugin', 'Sent'),
            Craft::t('newsletter-plugin', 'Failed'),
            Craft::t('newsletter-plugin', 'Unsubscribed'),
        ];
    }

    /** @return array<int, array<int, string|int>> */
    public function getCsvRows(CampaignFilter $filter): array
    {
        return array_map(fn(CampaignReport $report) => [
            $report->campaign->name,
            // The saved value, not its translated name, so it is the same in every language.
            $report->campaign->status,
            $report->campaign->getAudienceName() ?? '',
            $report->campaign->dateStarted->format('Y-m-d H:i'),
            $report->getRecipientCount(),
            $report->sent,
            $report->failed,
            $report->unsubscribed,
        ], $this->getReports($filter));
    }

    /**
     * Counts the emails of all campaigns with one query, so a long page stays fast.
     *
     * @param Campaign[] $campaigns
     * @return CampaignReport[]
     */
    private function createReports(array $campaigns): array
    {
        $rows = (new Query())
            ->select([
                'campaignId',
                'status',
                'people' => 'COUNT(*)',
                'unsubscribed' => 'COUNT(CASE WHEN [[hasUnsubscribed]] THEN 1 END)',
            ])
            ->from(Table::RECIPIENTS)
            ->where(['campaignId' => array_map(fn(Campaign $campaign) => $campaign->id, $campaigns)])
            ->groupBy(['campaignId', 'status'])
            ->all();
        $people = [];
        $unsubscribed = [];

        foreach ($rows as $row) {
            $people[$row['campaignId']][$row['status']] = (int)$row['people'];
            $unsubscribed[$row['campaignId']] = ($unsubscribed[$row['campaignId']] ?? 0) + (int)$row['unsubscribed'];
        }

        return array_map(fn(Campaign $campaign) => new CampaignReport(
            campaign: $campaign,
            waiting: $people[$campaign->id][CampaignSender::WAITING] ?? 0,
            sent: $people[$campaign->id][CampaignSender::SENT] ?? 0,
            failed: $people[$campaign->id][CampaignSender::FAILED] ?? 0,
            unsubscribed: $unsubscribed[$campaign->id] ?? 0,
        ), $campaigns);
    }
}
