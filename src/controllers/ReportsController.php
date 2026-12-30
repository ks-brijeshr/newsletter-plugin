<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\Html;
use craft\helpers\UrlHelper;
use craft\i18n\Locale;
use craft\web\Response as CraftResponse;
use DateTime;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\CampaignFilter;
use local\newsletterplugin\models\CampaignReport;
use local\newsletterplugin\Plugin;
use yii\web\BadRequestHttpException;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Control panel page with the numbers of every campaign. One campaign has its own page
 * in CampaignsController.
 */
class ReportsController extends BaseCpController
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Checked here once, so it covers every action below.
        Plugin::getInstance()->getFeatures()->requireEnabled(Feature::REPORTS);

        return true;
    }

    public function actionIndex(): Response
    {
        $features = Plugin::getInstance()->getFeatures();

        return $this->renderTemplate('newsletter-plugin/reports/_index', [
            'canFilterByDate' => $features->isEnabled(Feature::REPORT_FILTERS),
            'canExport' => $features->isEnabled(Feature::REPORT_EXPORT),
        ]);
    }

    /** Sends one page of rows to the table on the reports page. */
    public function actionTableData(): Response
    {
        $plugin = Plugin::getInstance();
        $filter = $this->getRequestedFilter();

        return $this->asTableData($plugin->getCampaigns()->getTotalSentCampaigns($filter), fn(int $offset, int $limit) => array_map(
            fn(CampaignReport $report) => $this->createTableRow($report),
            $plugin->getReports()->getReports($filter, $offset, $limit),
        ));
    }

    /**
     * Downloads the reports that the page shows as a CSV file.
     *
     * Craft writes the file. It also makes a value such as "=1+1" harmless, because
     * Excel would run it as a formula.
     *
     * @throws ForbiddenHttpException if the edition doesn't include it
     */
    public function actionExport(): Response
    {
        $plugin = Plugin::getInstance();
        $plugin->getFeatures()->requireEnabled(Feature::REPORT_EXPORT);

        $reports = $plugin->getReports();

        $this->response->format = CraftResponse::FORMAT_CSV;
        $this->response->formatters[CraftResponse::FORMAT_CSV]['headers'] = $reports->getCsvHeadings();
        $this->response->data = $reports->getCsvRows($this->getRequestedFilter());
        $this->response->setDownloadHeaders('reports-' . date('Y-m-d') . '.csv');

        return $this->response;
    }

    /**
     * The campaigns that were chosen above the table.
     *
     * @throws ForbiddenHttpException if a date was chosen and the edition doesn't include the date filter
     * @throws BadRequestHttpException
     */
    private function getRequestedFilter(): CampaignFilter
    {
        $startDate = $this->getDateParam('startDate');
        $endDate = $this->getDateParam('endDate');

        if ($startDate || $endDate) {
            Plugin::getInstance()->getFeatures()->requireEnabled(Feature::REPORT_FILTERS);
        }

        return new CampaignFilter(
            status: $this->request->getParam('status'),
            search: $this->request->getParam('search'),
            sentSince: $startDate,
            // The date is midnight. The end date itself also belongs to the time that was chosen.
            sentBefore: $endDate?->modify('+1 day'),
        );
    }

    /**
     * Midnight of a date such as "2026-12-31", in the site's time zone.
     *
     * @throws BadRequestHttpException if it isn't a date
     */
    private function getDateParam(string $name): ?DateTime
    {
        $value = $this->request->getParam($name);

        if (!$value) {
            return null;
        }

        return DateTime::createFromFormat('!Y-m-d', $value) ?: throw new BadRequestHttpException("Invalid date: $name");
    }

    /**
     * Craft's table escapes "title" itself but prints every other column as HTML.
     * So text typed by a user must be encoded here.
     */
    private function createTableRow(CampaignReport $report): array
    {
        $campaign = $report->campaign;
        $formatter = Craft::$app->getFormatter();

        return [
            'id' => $campaign->id,
            'title' => $campaign->name,
            'url' => UrlHelper::cpUrl("newsletter-plugin/campaigns/$campaign->id"),
            'campaignStatus' => $this->createStatusCell($campaign),
            // Not a column. It tells live-campaigns.js to ask for new rows.
            'isSending' => $campaign->isSending(),
            'audience' => Html::encode($campaign->getAudienceName() ?? ''),
            'dateStarted' => $formatter->asDatetime($campaign->dateStarted, Locale::LENGTH_SHORT),
            'recipients' => $formatter->asInteger($report->getRecipientCount()),
            'sent' => $formatter->asInteger($report->sent),
            'failed' => $formatter->asInteger($report->failed),
            'unsubscribed' => $formatter->asInteger($report->unsubscribed),
        ];
    }
}
