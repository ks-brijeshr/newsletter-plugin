<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\Html;
use craft\helpers\UrlHelper;
use craft\i18n\Locale;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Campaign;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\models\SubscriberFilter;
use local\newsletterplugin\Plugin;
use yii\validators\EmailValidator;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Control panel pages for campaigns: overview, write, preview, test, send, continue and delete.
 */
class CampaignsController extends BaseCpController
{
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
     * The page to write a campaign. After sending, it only shows the campaign.
     *
     * @param Campaign|null $campaign Set by Craft when saving failed, so the
     * form shows what the user typed together with the errors
     * @throws NotFoundHttpException
     */
    public function actionEdit(?int $campaignId = null, ?Campaign $campaign = null): Response
    {
        $plugin = Plugin::getInstance();
        $campaign ??= $campaignId ? $this->findCampaign($campaignId) : new Campaign();

        if (!$campaign->isDraft()) {
            return $this->renderTemplate('newsletter-plugin/campaigns/_sent', $this->getNumbers($campaign) + [
                'html' => $plugin->getMergeTags()->replaceInHtml($campaign->body, $this->createReader()),
            ]);
        }

        return $this->renderTemplate('newsletter-plugin/campaigns/_edit', [
            'campaign' => $campaign,
            'audienceOptions' => $this->getAudienceOptions($campaign),
            'canUseSegments' => $plugin->getFeatures()->isEnabled(Feature::SEGMENTS),
            'canUseMergeTags' => $plugin->getFeatures()->isEnabled(Feature::MERGE_TAGS),
            // The editor works in the browser. Its only request, the image upload, checks the edition itself.
            'canUseEditor' => $plugin->getFeatures()->isEnabled(Feature::EMAIL_EDITOR),
            'canUploadImages' => $plugin->getImages()->getUploadVolume() !== null,
        ]);
    }

    /**
     * The numbers of a campaign again, for its page. live-campaigns.js asks for them while the emails go out.
     *
     * @throws NotFoundHttpException
     */
    public function actionNumbers(): Response
    {
        $this->requireAcceptsJson();

        $campaign = $this->findCampaign((int)$this->request->getRequiredParam('campaignId'));

        return $this->asJson([
            'isSending' => $campaign->isSending(),
            'html' => $this->getView()->renderTemplate('newsletter-plugin/campaigns/_numbers', $this->getNumbers($campaign)),
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $campaign = $this->getCampaignFromForm();

        if (!$campaign->isDraft()) {
            return $this->asAlreadySent();
        }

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

    /** Saves the campaign as it is typed in the form, and sends it to its list or segment. */
    public function actionSend(): ?Response
    {
        $this->requirePostRequest();
        // Only a saved campaign. Sending a new one twice by accident would create two of them.
        $this->request->getRequiredBodyParam('campaignId');

        $plugin = Plugin::getInstance();
        $campaign = $this->getCampaignFromForm();

        if (!$campaign->isDraft()) {
            return $this->asAlreadySent();
        }

        $campaign->setScenario(Campaign::SCENARIO_SEND);

        if (!$plugin->getCampaigns()->saveCampaign($campaign) || !$plugin->getCampaignSender()->start($campaign)) {
            return $this->asModelFailure(
                $campaign,
                Craft::t('newsletter-plugin', 'Couldn’t send campaign.'),
                'campaign',
            );
        }

        return $this->asModelSuccess(
            $campaign,
            Craft::t('newsletter-plugin', 'The campaign is being sent.'),
            'campaign',
        );
    }

    /** The "Continue sending" button of a campaign that stopped. */
    public function actionResume(): ?Response
    {
        $this->requirePostRequest();

        $campaign = $this->findCampaign((int)$this->request->getRequiredBodyParam('campaignId'));

        if (!Plugin::getInstance()->getCampaignSender()->resume($campaign)) {
            return $this->asFailure(Craft::t('newsletter-plugin', 'This campaign was already sent.'));
        }

        return $this->asSuccess(Craft::t('newsletter-plugin', 'The campaign is being sent.'));
    }

    /** The email as the logged-in user would get it. Nothing is saved or sent. */
    public function actionPreview(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $reader = $this->createReader();
        $mergeTags = Plugin::getInstance()->getMergeTags();

        return $this->asJson([
            'subject' => $mergeTags->replaceInText($this->request->getBodyParam('subject', ''), $reader),
            'html' => $mergeTags->replaceInHtml($this->request->getBodyParam('body', ''), $reader),
        ]);
    }

    /** Sends the campaign to one address, as it is typed in the form. */
    public function actionSendTest(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $address = trim($this->request->getBodyParam('address', ''));

        if (!(new EmailValidator())->validate($address)) {
            return $this->asFailure(Craft::t('newsletter-plugin', 'Enter a valid email for the test.'));
        }

        $campaign = new Campaign([
            'subject' => $this->request->getBodyParam('subject'),
            'body' => $this->request->getBodyParam('body'),
        ]);
        $campaign->setScenario(Campaign::SCENARIO_TEST);

        // Only what is in the email. The campaign may not have a name yet.
        if (!$campaign->validate(['subject', 'body'])) {
            return $this->asFailure(implode(' ', $campaign->getErrorSummary(true)));
        }

        $plugin = Plugin::getInstance();
        // Someone who isn't a subscriber has no name, so the test shows the fallbacks.
        $reader = $plugin->getSubscribers()->getSubscriberByEmail($address) ?? new Subscriber(['email' => $address]);

        if (!$plugin->getEmails()->sendCampaign($campaign, $reader)) {
            return $this->asFailure(Craft::t('newsletter-plugin', 'Couldn’t send the test email. Check your site’s email settings.'));
        }

        return $this->asSuccess(Craft::t('newsletter-plugin', 'Test email sent to {email}.', ['email' => $address]));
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

    /** @return array<string, mixed> Variables for campaigns/_numbers.twig */
    private function getNumbers(Campaign $campaign): array
    {
        $plugin = Plugin::getInstance();

        return [
            'campaign' => $campaign,
            'report' => $plugin->getReports()->getReport($campaign),
            'canUseReports' => $plugin->getFeatures()->isEnabled(Feature::REPORTS),
        ];
    }

    /**
     * The campaign from the form that was sent, with everything the user typed.
     *
     * @throws ForbiddenHttpException if a segment was chosen and the edition doesn't include segments
     */
    private function getCampaignFromForm(): Campaign
    {
        $campaignId = $this->request->getBodyParam('campaignId');
        $campaign = $campaignId ? $this->findCampaign((int)$campaignId) : new Campaign();

        $campaign->name = $this->request->getBodyParam('name');
        $campaign->subject = $this->request->getBodyParam('subject');
        $campaign->body = $this->request->getBodyParam('body');

        $savedSegmentId = $campaign->segmentId;
        // Without this field in the form, the campaign keeps its list or segment.
        $campaign->setAudience($this->request->getBodyParam('audience', $campaign->getAudience()));

        // Only choosing a segment is blocked. A draft from Pro keeps its segment, but can't be sent in Lite.
        if ($campaign->segmentId !== null && $campaign->segmentId !== $savedSegmentId) {
            Plugin::getInstance()->getFeatures()->requireEnabled(Feature::SEGMENTS);
        }

        return $campaign;
    }

    /**
     * The lists and segments to choose from, each with the number of people who would get the campaign now.
     *
     * @return array<int, array<string, string>> Options for Craft's select field
     */
    private function getAudienceOptions(Campaign $campaign): array
    {
        $plugin = Plugin::getInstance();
        $options = [['label' => Craft::t('newsletter-plugin', 'Choose a list or a segment'), 'value' => '']];
        $lists = $this->getListsForField();

        if ($lists) {
            $options[] = ['optgroup' => Craft::t('newsletter-plugin', 'Lists')];
            $subscribedCounts = $plugin->getLists()->getSubscribedCounts();

            foreach ($lists as $list) {
                $options[] = $this->createAudienceOption($list->name, $subscribedCounts[$list->id] ?? 0, "list:$list->id");
            }
        }

        if (!$plugin->getFeatures()->isEnabled(Feature::SEGMENTS)) {
            // The segment of a draft from Pro stays in the field, so saving the draft doesn't remove it.
            if ($campaign->segmentId !== null) {
                $options[] = ['label' => $campaign->segmentName, 'value' => $campaign->getAudience()];
            }

            return $options;
        }

        $segments = $plugin->getSegments()->getSegments();

        if ($segments) {
            $options[] = ['optgroup' => Craft::t('newsletter-plugin', 'Segments')];

            foreach ($segments as $segment) {
                $count = $plugin->getSubscribers()->getTotalSubscribers(new SubscriberFilter(
                    status: Subscriber::STATUS_SUBSCRIBED,
                    segment: $segment,
                ));
                $options[] = $this->createAudienceOption($segment->name, $count, "segment:$segment->id");
            }
        }

        return $options;
    }

    /** @return array<string, string> */
    private function createAudienceOption(string $name, int $subscribedCount, string $value): array
    {
        return [
            'label' => Craft::t('newsletter-plugin', '{name} ({count} subscribed)', [
                'name' => $name,
                'count' => $subscribedCount,
            ]),
            'value' => $value,
        ];
    }

    /** For a form that was still open in another tab when the campaign was sent. */
    private function asAlreadySent(): ?Response
    {
        return $this->asFailure(Craft::t('newsletter-plugin', 'This campaign was already sent, so it can’t be changed.'));
    }

    /** The logged-in user as a subscriber, to show an email with their name in it. */
    private function createReader(): Subscriber
    {
        $user = Craft::$app->getUser()->getIdentity();

        return new Subscriber([
            'email' => $user->email,
            'firstName' => $user->firstName,
            'lastName' => $user->lastName,
        ]);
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
        return [
            'id' => $campaign->id,
            'title' => $campaign->name,
            'url' => UrlHelper::cpUrl("newsletter-plugin/campaigns/$campaign->id"),
            'subject' => Html::encode($campaign->subject ?? ''),
            'audience' => Html::encode($campaign->getAudienceName() ?? ''),
            'campaignStatus' => $this->createStatusCell($campaign),
            // Not a column. It tells live-campaigns.js to ask for new rows.
            'isSending' => $campaign->isSending(),
            'dateAdded' => Craft::$app->getFormatter()->asDate($campaign->dateCreated, Locale::LENGTH_SHORT),
        ];
    }
}
