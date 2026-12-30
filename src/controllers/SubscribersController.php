<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\App;
use craft\helpers\Html;
use craft\helpers\UrlHelper;
use craft\i18n\Locale;
use craft\web\Response as CraftResponse;
use craft\web\UploadedFile;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\errors\ImportException;
use local\newsletterplugin\models\ImportResult;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\models\SubscriberFilter;
use local\newsletterplugin\Plugin;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Control panel pages for subscribers: list, add, edit, delete, import and export.
 */
class SubscribersController extends BaseCpController
{
    /** Colour of the dot shown next to each status. */
    private const STATUS_COLORS = [
        Subscriber::STATUS_SUBSCRIBED => 'green',
        Subscriber::STATUS_PENDING => 'yellow',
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
        $features = Plugin::getInstance()->getFeatures();

        return $this->renderTemplate('newsletter-plugin/subscribers/_index', [
            'canImport' => $features->isEnabled(Feature::CSV_IMPORT),
            'canExport' => $features->isEnabled(Feature::CSV_EXPORT),
        ]);
    }

    /** Sends one page of rows to the table of all subscribers, and to the table of a segment. */
    public function actionTableData(): Response
    {
        $service = Plugin::getInstance()->getSubscribers();
        $filter = $this->getRequestedFilter();

        return $this->asTableData($service->getTotalSubscribers($filter), fn(int $offset, int $limit) => array_map(
            fn(Subscriber $subscriber) => $this->createTableRow($subscriber),
            $service->getSubscribers($offset, $limit, $filter),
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

        return $this->renderTemplate('newsletter-plugin/subscribers/_edit', [
            'subscriber' => $subscriber,
            // After an error, still the status from before the first save. See actionSave().
            'shownStatus' => $this->request->getBodyParam('shownStatus', $subscriber->status),
            'lists' => $this->getListsForField(),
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

        $status = $this->request->getBodyParam('status', $subscriber->status);

        // Someone can unsubscribe while this form is open. Saving their phone number must not
        // subscribe them again, so the status counts only if it was changed in the form.
        if ($status !== $this->request->getBodyParam('shownStatus')) {
            $subscriber->status = $status;
        }

        // Without a lists field in the form, the subscriber keeps their lists.
        $subscriber->listIds = $this->getPostedListIds() ?? $subscriber->listIds;

        if (!Plugin::getInstance()->getSubscribers()->saveSubscriber($subscriber)) {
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
     * Downloads all subscribers, or those of a segment, as a CSV file.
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
        $this->response->data = $csv->getRows($this->getRequestedFilter());
        $this->response->setDownloadHeaders('subscribers-' . date('Y-m-d') . '.csv');

        return $this->response;
    }

    /**
     * The page to upload a CSV file.
     *
     * @throws ForbiddenHttpException if the edition doesn't include CSV import
     */
    public function actionImport(): Response
    {
        Plugin::getInstance()->getFeatures()->requireEnabled(Feature::CSV_IMPORT);

        return $this->renderImportPage();
    }

    /**
     * Imports the uploaded file and shows the page again with the result.
     *
     * @throws ForbiddenHttpException if the edition doesn't include CSV import
     */
    public function actionRunImport(): Response
    {
        $this->requirePostRequest();

        $plugin = Plugin::getInstance();
        $plugin->getFeatures()->requireEnabled(Feature::CSV_IMPORT);

        // A big file needs more time and memory than a normal page.
        App::maxPowerCaptain();

        try {
            $result = $plugin->getSubscriberCsv()->import(
                $this->getUploadedCsvPath(),
                $this->getPostedListIds() ?? [],
                (bool)$this->request->getBodyParam('updateExisting'),
            );
        } catch (ImportException $e) {
            $this->setFailFlash(Craft::t('newsletter-plugin', 'Couldn’t import the file.'));
            return $this->renderImportPage(fileError: $e->getMessage());
        }

        $this->setSuccessFlash(Craft::t('newsletter-plugin', 'Import finished.'));
        return $this->renderImportPage($result);
    }

    private function renderImportPage(?ImportResult $result = null, ?string $fileError = null): Response
    {
        return $this->renderTemplate('newsletter-plugin/subscribers/_import', [
            'result' => $result,
            'fileError' => $fileError,
            'lists' => $this->getListsForField(),
            // After an import, the form keeps what was chosen.
            'listIds' => $this->getPostedListIds() ?? [],
            'updateExisting' => (bool)$this->request->getBodyParam('updateExisting'),
        ]);
    }

    /** @throws ImportException if no CSV file was uploaded */
    private function getUploadedCsvPath(): string
    {
        $file = UploadedFile::getInstanceByName('file');

        if ($file === null || strtolower($file->getExtension()) !== 'csv') {
            throw new ImportException(Craft::t('newsletter-plugin', 'Choose a CSV file.'));
        }

        if ($file->getHasError()) {
            throw new ImportException(Craft::t('newsletter-plugin', 'The file couldn’t be uploaded. It may be too big for this server.'));
        }

        return $file->tempName;
    }

    /**
     * The lists that were ticked in a form.
     *
     * @return int[]|null null if the form had no lists field, or the edition has no lists
     */
    private function getPostedListIds(): ?array
    {
        $listIds = $this->request->getBodyParam('listIds');

        if ($listIds === null || !Plugin::getInstance()->getFeatures()->isEnabled(Feature::LISTS)) {
            return null;
        }

        // An empty string means that every box was unticked.
        return array_map('intval', (array)($listIds ?: []));
    }

    /**
     * The subscribers that the page asks for. The page with all subscribers sends no parameters.
     *
     * @throws ForbiddenHttpException if the edition doesn't include segments
     * @throws NotFoundHttpException if the segment doesn't exist
     */
    private function getRequestedFilter(): SubscriberFilter
    {
        $segmentId = $this->request->getParam('segmentId');

        return new SubscriberFilter(
            status: $this->request->getParam('status'),
            segment: $segmentId ? $this->findSegment((int)$segmentId) : null,
            emailStart: $this->request->getParam('search'),
        );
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
        $formatter = Craft::$app->getFormatter();

        return [
            'id' => $subscriber->id,
            'title' => $subscriber->email,
            'url' => UrlHelper::cpUrl("newsletter-plugin/subscribers/$subscriber->id"),
            'name' => Html::encode(trim("$subscriber->firstName $subscriber->lastName")),
            'phone' => Html::encode($subscriber->phone ?? ''),
            'subscriberStatus' => Html::tag('span', '', [
                'class' => ['status', self::STATUS_COLORS[$subscriber->status]],
            ]) . Html::encode($statusLabel),
            'dateAdded' => $formatter->asDate($subscriber->dateCreated, Locale::LENGTH_SHORT),
            'dateUpdated' => $formatter->asDate($subscriber->dateUpdated, Locale::LENGTH_SHORT),
        ];
    }
}
