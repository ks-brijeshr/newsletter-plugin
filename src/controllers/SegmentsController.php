<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\UrlHelper;
use craft\i18n\Locale;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Segment;
use local\newsletterplugin\models\SegmentCondition;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\models\SubscriberFilter;
use local\newsletterplugin\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Control panel pages for segments: overview, the people in one, add, edit and delete.
 *
 * SubscribersController loads the people for the table and the CSV export.
 */
class SegmentsController extends BaseCpController
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Without the feature, the first page only explains it. The menu always links to it.
        if ($action->id !== 'index') {
            Plugin::getInstance()->getFeatures()->requireEnabled(Feature::SEGMENTS);
        }

        return true;
    }

    public function actionIndex(): Response
    {
        return $this->renderTemplate('newsletter-plugin/segments/_index', [
            'canUseSegments' => Plugin::getInstance()->getFeatures()->isEnabled(Feature::SEGMENTS),
        ]);
    }

    /** Sends one page of rows to the table on the segments page. */
    public function actionTableData(): Response
    {
        $service = Plugin::getInstance()->getSegments();

        return $this->asTableData($service->getTotalSegments(), fn(int $offset, int $limit) => array_map(
            fn(Segment $segment) => $this->createTableRow($segment),
            $service->getSegments($offset, $limit),
        ));
    }

    /**
     * The people in one segment.
     *
     * @throws NotFoundHttpException
     */
    public function actionView(int $segmentId): Response
    {
        $features = Plugin::getInstance()->getFeatures();
        $segment = $this->findSegment($segmentId);
        $tabs = $this->createTabs($segment);
        $status = $this->request->getQueryParam('status', '');

        return $this->renderTemplate('newsletter-plugin/segments/_view', [
            'segment' => $segment,
            // A list or a campaign in a condition may have been deleted.
            'isBroken' => !$segment->validate(),
            'tabs' => $tabs,
            'status' => isset($tabs[$status]) ? $status : '',
            'canExport' => $features->isEnabled(Feature::CSV_EXPORT),
        ]);
    }

    /**
     * The add and edit page.
     *
     * @param Segment|null $segment Set by Craft when saving failed, so the
     * form shows what the user typed together with the errors
     * @throws NotFoundHttpException
     */
    public function actionEdit(?int $segmentId = null, ?Segment $segment = null): Response
    {
        $segment ??= $segmentId
            ? $this->findSegment($segmentId)
            // Starts with one empty condition to fill in.
            : new Segment(['conditions' => [new SegmentCondition()]]);

        return $this->renderTemplate('newsletter-plugin/segments/_edit', [
            'segment' => $segment,
            'lists' => $this->getListsForField(),
            'campaigns' => Plugin::getInstance()->getCampaigns()->getSentCampaigns(),
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $segmentId = $this->request->getBodyParam('segmentId');
        $segment = $segmentId ? $this->findSegment((int)$segmentId) : new Segment();
        $segment->name = $this->request->getBodyParam('name');
        $segment->matchType = $this->request->getBodyParam('matchType', $segment->matchType);
        // array_values(), because removing a row in the form leaves a gap in the numbers.
        $segment->conditions = array_map(fn(array $condition) => new SegmentCondition([
            'type' => $condition['type'] ?? null,
            'value' => $condition['value'] ?? null,
        ]), array_values($this->request->getBodyParam('conditions', [])));

        if (!Plugin::getInstance()->getSegments()->saveSegment($segment)) {
            return $this->asModelFailure(
                $segment,
                Craft::t('newsletter-plugin', 'Couldn’t save segment.'),
                'segment',
            );
        }

        return $this->asModelSuccess(
            $segment,
            Craft::t('newsletter-plugin', 'Segment saved.'),
            'segment',
        );
    }

    public function actionDelete(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $id = (int)$this->request->getRequiredBodyParam('id');

        if (!Plugin::getInstance()->getSegments()->deleteSegmentById($id)) {
            return $this->asFailure(Craft::t('newsletter-plugin', 'Couldn’t delete segment.'));
        }

        return $this->asSuccess();
    }

    /**
     * The tabs above the people. Each one is a normal link that opens the page with another status.
     *
     * @return array<string, array{label: string, url: string}> Tabs by status. "" is everyone
     */
    private function createTabs(Segment $segment): array
    {
        $labels = [
            '' => 'All',
            Subscriber::STATUS_SUBSCRIBED => 'Subscribed',
            Subscriber::STATUS_UNSUBSCRIBED => 'Unsubscribed',
        ];
        $tabs = [];

        foreach ($labels as $status => $label) {
            $tabs[$status] = [
                'label' => Craft::t('newsletter-plugin', $label) . ' (' . $this->countPeople($segment, $status ?: null) . ')',
                'url' => UrlHelper::cpUrl("newsletter-plugin/segments/$segment->id", $status ? ['status' => $status] : null),
            ];
        }

        return $tabs;
    }

    private function countPeople(Segment $segment, ?string $status = null): string
    {
        $filter = new SubscriberFilter(status: $status, segment: $segment);

        return Craft::$app->getFormatter()->asInteger(Plugin::getInstance()->getSubscribers()->getTotalSubscribers($filter));
    }

    /** Craft's table escapes "title" itself, and the other columns hold no text typed by a user. */
    private function createTableRow(Segment $segment): array
    {
        return [
            'id' => $segment->id,
            'title' => $segment->name,
            'url' => UrlHelper::cpUrl("newsletter-plugin/segments/$segment->id"),
            'subscribedCount' => $this->countPeople($segment, Subscriber::STATUS_SUBSCRIBED),
            'subscriberCount' => $this->countPeople($segment),
            'dateAdded' => Craft::$app->getFormatter()->asDate($segment->dateCreated, Locale::LENGTH_SHORT),
        ];
    }
}
