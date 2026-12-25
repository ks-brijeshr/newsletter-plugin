<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\Html;
use craft\helpers\UrlHelper;
use craft\i18n\Locale;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Campaign;
use local\newsletterplugin\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Control panel pages for campaigns: overview, write, edit and delete.
 */
class CampaignsController extends BaseCpController
{
    /** Colour of the dot shown next to each status. */
    private const STATUS_COLORS = [
        Campaign::STATUS_DRAFT => 'light',
    ];

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Checked here once, so it covers every action below.
        Plugin::getInstance()->getFeatures()->requireEnabled(Feature::CAMPAIGNS);

        return true;
    }

    public function actionIndex(): Response
    {
        return $this->renderTemplate('newsletter-plugin/campaigns/_index');
    }

    /** Sends one page of rows to the table on the campaigns page. */
    public function actionTableData(): Response
    {
        $service = Plugin::getInstance()->getCampaigns();

        return $this->asTableData($service->getTotalCampaigns(), fn(int $offset, int $limit) => array_map(
            fn(Campaign $campaign) => $this->createTableRow($campaign),
            $service->getCampaigns($offset, $limit),
        ));
    }

    /**
     * The page to write a campaign.
     *
     * @param Campaign|null $campaign Set by Craft when saving failed, so the
     * form shows what the user typed together with the errors
     * @throws NotFoundHttpException
     */
    public function actionEdit(?int $campaignId = null, ?Campaign $campaign = null): Response
    {
        $campaign ??= $campaignId ? $this->findCampaign($campaignId) : new Campaign();

        return $this->renderTemplate('newsletter-plugin/campaigns/_edit', [
            'campaign' => $campaign,
            'lists' => $this->getListsForField(),
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $campaignId = $this->request->getBodyParam('campaignId');
        $campaign = $campaignId ? $this->findCampaign((int)$campaignId) : new Campaign();

        $campaign->name = $this->request->getBodyParam('name');
        $campaign->subject = $this->request->getBodyParam('subject');
        $campaign->body = $this->request->getBodyParam('body');
        // Without a list field in the form, the campaign keeps its list.
        $campaign->listId = (int)$this->request->getBodyParam('listId', $campaign->listId) ?: null;

        if (!Plugin::getInstance()->getCampaigns()->saveCampaign($campaign)) {
            return $this->asModelFailure(
                $campaign,
                Craft::t('newsletter-plugin', 'Couldn’t save campaign.'),
                'campaign',
            );
        }

        return $this->asModelSuccess(
            $campaign,
            Craft::t('newsletter-plugin', 'Campaign saved.'),
            'campaign',
        );
    }

    public function actionDelete(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $id = (int)$this->request->getRequiredBodyParam('id');

        if (!Plugin::getInstance()->getCampaigns()->deleteCampaignById($id)) {
            return $this->asFailure(Craft::t('newsletter-plugin', 'Couldn’t delete campaign.'));
        }

        return $this->asSuccess();
    }

    /** @throws NotFoundHttpException */
    private function findCampaign(int $id): Campaign
    {
        return Plugin::getInstance()->getCampaigns()->getCampaignById($id)
            ?? throw new NotFoundHttpException('Campaign not found');
    }

    /**
     * Craft's table escapes "title" itself but prints every other column as HTML.
     * So text typed by a user must be encoded here.
     */
    private function createTableRow(Campaign $campaign): array
    {
        $statusLabel = Craft::t('newsletter-plugin', Campaign::STATUSES[$campaign->status]);

        return [
            'id' => $campaign->id,
            'title' => $campaign->name,
            'url' => UrlHelper::cpUrl("newsletter-plugin/campaigns/$campaign->id"),
            'subject' => Html::encode($campaign->subject ?? ''),
            'list' => Html::encode($campaign->listName ?? ''),
            'campaignStatus' => Html::tag('span', '', [
                'class' => ['status', self::STATUS_COLORS[$campaign->status]],
            ]) . Html::encode($statusLabel),
            'dateAdded' => Craft::$app->getFormatter()->asDate($campaign->dateCreated, Locale::LENGTH_SHORT),
        ];
    }
}
