<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\Html;
use craft\helpers\UrlHelper;
use craft\i18n\Locale;
use craft\web\Response as CraftResponse;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\Plugin;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Control panel pages for subscribers: list, add, edit, delete and export.
 */
class SubscribersController extends BaseCpController
{
    /** Colour of the dot shown next to each status. */
    private const STATUS_COLORS = [
        Subscriber::STATUS_SUBSCRIBED => 'green',
        Subscriber::STATUS_UNSUBSCRIBED => 'light',
        Subscriber::STATUS_BOUNCED => 'orange',
        Subscriber::STATUS_SUPPRESSED => 'red',
    ];

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Checked here once, so it covers every action below.
        Plugin::getInstance()->getFeatures()->requireEnabled(Feature::SUBSCRIBERS);

        return true;
    }

    public function actionIndex(): Response
    {
        return $this->renderTemplate('newsletter-plugin/subscribers/_index', [
            'canExport' => Plugin::getInstance()->getFeatures()->isEnabled(Feature::CSV_EXPORT),
        ]);
    }

    /** Sends one page of rows to the table on the list page. */
    public function actionTableData(): Response
    {
        $service = Plugin::getInstance()->getSubscribers();

        return $this->asTableData($service->getTotalSubscribers(), fn(int $offset, int $limit) => array_map(
            fn(Subscriber $subscriber) => $this->createTableRow($subscriber),
            $service->getSubscribers($offset, $limit),
        ));
    }

    /**
     * The add and edit page.
     *
     * @param Subscriber|null $subscriber Set by Craft when saving failed, so the
     * form shows what the user typed together with the errors
     * @throws NotFoundHttpException
     */
    public function actionEdit(?int $subscriberId = null, ?Subscriber $subscriber = null): Response
    {
        $subscriber ??= $subscriberId ? $this->findSubscriber($subscriberId) : new Subscriber();
        $plugin = Plugin::getInstance();

        return $this->renderTemplate('newsletter-plugin/subscribers/_edit', [
            'subscriber' => $subscriber,
            // Empty hides the field, for an edition without lists and for a site that has none yet.
            'lists' => $plugin->getFeatures()->isEnabled(Feature::LISTS) ? $plugin->getLists()->getLists() : [],
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $subscriberId = $this->request->getBodyParam('subscriberId');
        $subscriber = $subscriberId ? $this->findSubscriber((int)$subscriberId) : new Subscriber();

        $subscriber->email = $this->request->getBodyParam('email');
        $subscriber->firstName = $this->request->getBodyParam('firstName');
        $subscriber->lastName = $this->request->getBodyParam('lastName');
        $subscriber->phone = $this->request->getBodyParam('phone');
        $subscriber->status = $this->request->getBodyParam('status', $subscriber->status);

        $plugin = Plugin::getInstance();
        $listIds = $this->request->getBodyParam('listIds');

        // Not sent when the form had no lists field. Then the subscriber keeps their lists.
        if ($listIds !== null && $plugin->getFeatures()->isEnabled(Feature::LISTS)) {
            // An empty string means that every box was unticked.
            $subscriber->listIds = array_map('intval', (array)($listIds ?: []));
        }

        if (!$plugin->getSubscribers()->saveSubscriber($subscriber)) {
            return $this->asModelFailure(
                $subscriber,
                Craft::t('newsletter-plugin', 'Couldn’t save subscriber.'),
                'subscriber',
            );
        }

        return $this->asModelSuccess(
            $subscriber,
            Craft::t('newsletter-plugin', 'Subscriber saved.'),
            'subscriber',
        );
    }

    public function actionDelete(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $id = (int)$this->request->getRequiredBodyParam('id');

        if (!Plugin::getInstance()->getSubscribers()->deleteSubscriberById($id)) {
            return $this->asFailure(Craft::t('newsletter-plugin', 'Couldn’t delete subscriber.'));
        }

        return $this->asSuccess();
    }

    /**
     * Downloads all subscribers as a CSV file.
     *
     * Craft writes the file. It also makes a value such as "=1+1" harmless, because
     * Excel would run it as a formula.
     *
     * @throws ForbiddenHttpException if the edition doesn't include CSV export
     */
    public function actionExport(): Response
    {
        $plugin = Plugin::getInstance();
        $plugin->getFeatures()->requireEnabled(Feature::CSV_EXPORT);

        $csv = $plugin->getSubscriberCsv();

        $this->response->format = CraftResponse::FORMAT_CSV;
        $this->response->formatters[CraftResponse::FORMAT_CSV]['headers'] = $csv->getHeadings();
        $this->response->data = $csv->getRows();
        $this->response->setDownloadHeaders('subscribers-' . date('Y-m-d') . '.csv');

        return $this->response;
    }

    /** @throws NotFoundHttpException */
    private function findSubscriber(int $id): Subscriber
    {
        return Plugin::getInstance()->getSubscribers()->getSubscriberById($id)
            ?? throw new NotFoundHttpException('Subscriber not found');
    }

    /**
     * Craft's table escapes "title" itself but prints every other column as HTML.
     * So text typed by a user must be encoded here.
     */
    private function createTableRow(Subscriber $subscriber): array
    {
        $statusLabel = Craft::t('newsletter-plugin', Subscriber::STATUSES[$subscriber->status]);

        return [
            'id' => $subscriber->id,
            'title' => $subscriber->email,
            'url' => UrlHelper::cpUrl("newsletter-plugin/subscribers/$subscriber->id"),
            'name' => Html::encode(trim("$subscriber->firstName $subscriber->lastName")),
            'phone' => Html::encode($subscriber->phone ?? ''),
            'subscriberStatus' => Html::tag('span', '', [
                'class' => ['status', self::STATUS_COLORS[$subscriber->status]],
            ]) . Html::encode($statusLabel),
            'dateAdded' => Craft::$app->getFormatter()->asDate($subscriber->dateCreated, Locale::LENGTH_SHORT),
        ];
    }
}
