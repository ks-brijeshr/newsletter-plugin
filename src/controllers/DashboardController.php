<?php

namespace local\newsletterplugin\controllers;

use craft\helpers\UrlHelper;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\Plugin;
use local\newsletterplugin\services\Dashboard;
use yii\web\BadRequestHttpException;
use yii\web\Response;

/**
 * The first page of the plugin: a graph of new subscribers, the most important numbers,
 * and the last campaign.
 */
class DashboardController extends BaseCpController
{
    public function actionIndex(): Response
    {
        $plugin = Plugin::getInstance();

        // The plugin opens on this page. An edition without the dashboard must not start with an error.
        if (!$plugin->getFeatures()->isEnabled(Feature::DASHBOARD)) {
            return $this->redirect(UrlHelper::cpUrl('newsletter-plugin/campaigns'));
        }

        $numbers = $this->getNumbers();

        // A graph without any people says nothing, so a new site sees the first steps instead.
        if ($numbers['subscribers']['total'] === 0) {
            return $this->renderTemplate('newsletter-plugin/dashboard/_first-steps', [
                'canUseLists' => $plugin->getFeatures()->isEnabled(Feature::LISTS),
                'canUseSubscribers' => $plugin->getFeatures()->isEnabled(Feature::SUBSCRIBERS),
                'canUseCampaigns' => $plugin->getFeatures()->isEnabled(Feature::CAMPAIGNS),
            ]);
        }

        return $this->renderTemplate('newsletter-plugin/dashboard/_index', $numbers + [
            'ranges' => Dashboard::RANGES,
        ]);
    }

    /**
     * The points of the graph, for dashboard.js.
     *
     * @throws BadRequestHttpException
     */
    public function actionGraph(): Response
    {
        $this->requireAcceptsJson();
        Plugin::getInstance()->getFeatures()->requireEnabled(Feature::DASHBOARD);

        $range = $this->request->getRequiredParam('range');

        if (!isset(Dashboard::RANGES[$range])) {
            throw new BadRequestHttpException("Invalid range: $range");
        }

        return $this->asJson([
            'unit' => Dashboard::RANGES[$range]['unit'],
            'dataTable' => Plugin::getInstance()->getDashboard()->getNewSubscribers($range),
        ]);
    }

    /** Everything below the graph again. dashboard.js asks for it after Refresh, and while a campaign is being sent. */
    public function actionNumbers(): Response
    {
        $this->requireAcceptsJson();
        Plugin::getInstance()->getFeatures()->requireEnabled(Feature::DASHBOARD);

        $numbers = $this->getNumbers();

        return $this->asJson([
            'isSending' => $numbers['lastReport']?->campaign->isSending() ?? false,
            'html' => $this->getView()->renderTemplate('newsletter-plugin/dashboard/_numbers', $numbers),
        ]);
    }

    /** The variables for dashboard/_numbers.twig. */
    private function getNumbers(): array
    {
        $plugin = Plugin::getInstance();
        $features = $plugin->getFeatures();
        $canUseCampaigns = $features->isEnabled(Feature::CAMPAIGNS);
        $lastReport = $canUseCampaigns ? $plugin->getDashboard()->getLastReport() : null;

        return [
            'subscribers' => $plugin->getDashboard()->getSubscriberCounts(),
            'canUseCampaigns' => $canUseCampaigns,
            'canUseReports' => $features->isEnabled(Feature::REPORTS),
            'lastReport' => $lastReport,
            'statusCell' => $lastReport ? $this->createStatusCell($lastReport->campaign) : '',
        ];
    }
}
