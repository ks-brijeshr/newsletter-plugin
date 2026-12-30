<?php

namespace local\newsletterplugin\services;

use craft\db\Query;
use craft\helpers\Db;
use craft\helpers\StringHelper;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\models\Campaign;
use local\newsletterplugin\models\CampaignFilter;
use local\newsletterplugin\records\CampaignRecord;
use yii\base\Component;
use yii\base\InvalidArgumentException;

/**
 * Reads and writes campaigns.
 */
class Campaigns extends Component
{
    /**
     * Campaigns, newest first. Their HTML is not loaded, because it can be long.
     *
     * @return Campaign[]
     */
    public function getCampaigns(int $offset, int $limit): array
    {
        $rows = $this->createQuery()
            // The ID decides the order when several were added in the same second.
            ->orderBy(['campaigns.dateCreated' => SORT_DESC, 'campaigns.id' => SORT_DESC])
            ->offset($offset)
            ->limit($limit)
            ->all();

        return array_map(fn(array $row) => $this->createCampaign($row), $rows);
    }

    /**
     * Campaigns that were sent or are being sent, last sent first. Their HTML is not loaded.
     *
     * @param int|null $limit null returns every campaign
     * @return Campaign[]
     */
    public function getSentCampaigns(?CampaignFilter $filter = null, int $offset = 0, ?int $limit = null): array
    {
        $rows = $this->createSentQuery($filter)
            ->orderBy(['campaigns.dateStarted' => SORT_DESC, 'campaigns.id' => SORT_DESC])
            ->offset($offset)
            ->limit($limit)
            ->all();

        return array_map(fn(array $row) => $this->createCampaign($row), $rows);
    }

    public function getTotalSentCampaigns(?CampaignFilter $filter = null): int
    {
        return (int)$this->createSentQuery($filter)->count();
    }

    public function getTotalCampaigns(): int
    {
        return (int)(new Query())->from(Table::CAMPAIGNS)->count();
    }

    /** One campaign, together with its HTML. */
    public function getCampaignById(int $id): ?Campaign
    {
        $row = $this->createQuery()
            ->addSelect(['campaigns.body'])
            ->where(['campaigns.id' => $id])
            ->one();

        return $row ? $this->createCampaign($row) : null;
    }

    /**
     * Saves a new campaign or an existing draft. Its status isn't saved: only
     * CampaignSender changes that, and an old browser tab must not undo it.
     *
     * @return bool false if the details aren't valid. The reasons are in $campaign->getErrors().
     * @throws InvalidArgumentException if the draft was deleted or sent in the meantime
     */
    public function saveCampaign(Campaign $campaign): bool
    {
        if (!$campaign->validate()) {
            return false;
        }

        $record = $campaign->id
            ? CampaignRecord::findOne(['id' => $campaign->id, 'status' => Campaign::STATUS_DRAFT])
            : new CampaignRecord(['status' => Campaign::STATUS_DRAFT]);

        if ($record === null) {
            throw new InvalidArgumentException("No draft exists with the ID $campaign->id.");
        }

        $record->name = $campaign->name;
        // Many MySQL databases can't store emoji, so they are saved as codes such as "&#x1f389;".
        $record->subject = $campaign->subject === null ? null : StringHelper::encodeMb4($campaign->subject);
        $record->body = $campaign->body === null ? null : StringHelper::encodeMb4($campaign->body);
        $record->listId = $campaign->listId;
        $record->segmentId = $campaign->segmentId;
        $record->save(false);

        $campaign->id = $record->id;

        return true;
    }

    /** Returns false if there was nothing to delete. */
    public function deleteCampaignById(int $id): bool
    {
        return Db::delete(Table::CAMPAIGNS, ['id' => $id]) > 0;
    }

    private function createCampaign(array $row): Campaign
    {
        foreach (['subject', 'body'] as $attribute) {
            if (isset($row[$attribute])) {
                $row[$attribute] = $this->decodeEmoji($row[$attribute]);
            }
        }

        return new Campaign($row);
    }

    /** Turns the codes that saveCampaign() made back into emoji. Other HTML codes stay as they are. */
    private function decodeEmoji(string $text): string
    {
        return preg_replace_callback('/&#x[0-9a-f]{5,6};/', fn(array $match) => html_entity_decode($match[0]), $text);
    }

    private function createSentQuery(?CampaignFilter $filter): Query
    {
        $filter ??= new CampaignFilter();
        $search = trim($filter->search ?? '');

        return $this->createQuery()
            ->where(['not', ['campaigns.status' => Campaign::STATUS_DRAFT]])
            // Yii leaves out every part that is null or empty.
            ->andFilterWhere(['campaigns.status' => $filter->status])
            ->andFilterWhere(['>=', 'campaigns.dateStarted', Db::prepareDateForDb($filter->sentSince)])
            ->andFilterWhere(['<', 'campaigns.dateStarted', Db::prepareDateForDb($filter->sentBefore)])
            ->andFilterWhere([
                'or',
                ['like', 'campaigns.name', $search],
                ['like', 'lists.name', $search],
                ['like', 'segments.name', $search],
            ]);
    }

    private function createQuery(): Query
    {
        return (new Query())
            ->select([
                'campaigns.id',
                'campaigns.uid',
                'campaigns.name',
                'campaigns.subject',
                'campaigns.listId',
                'campaigns.segmentId',
                'campaigns.status',
                'campaigns.dateCreated',
                'campaigns.dateStarted',
                'campaigns.dateSent',
                'listName' => 'lists.name',
                'segmentName' => 'segments.name',
            ])
            ->from(['campaigns' => Table::CAMPAIGNS])
            // Left joins, because a campaign has only a list or a segment, and a draft maybe none of them.
            ->leftJoin(['lists' => Table::LISTS], '[[lists.id]] = [[campaigns.listId]]')
            ->leftJoin(['segments' => Table::SEGMENTS], '[[segments.id]] = [[campaigns.segmentId]]');
    }
}
