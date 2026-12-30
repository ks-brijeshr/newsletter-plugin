<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\AdminTable;
use craft\helpers\Html;
use craft\web\Controller;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Campaign;
use local\newsletterplugin\models\Segment;
use local\newsletterplugin\models\SubscriberList;
use local\newsletterplugin\Plugin;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Base for all control panel controllers of the plugin.
 */
abstract class BaseCpController extends Controller
{
    /** Colour of the dot shown next to each status of a campaign. */
    private const CAMPAIGN_STATUS_COLORS = [
        Campaign::STATUS_DRAFT => 'light',
        Campaign::STATUS_SENDING => 'orange',
        Campaign::STATUS_STOPPED => 'red',
        Campaign::STATUS_SENT => 'green',
    ];

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Craft checks this itself for /admin/newsletter-plugin URLs, but not when an
        // action is called directly through /admin/actions/newsletter-plugin/...
        $this->requirePermission('accessPlugin-newsletter-plugin');

        return true;
    }

    /**
     * Sends one page of rows to a Craft.VueAdminTable.
     *
     * @param int $total Number of rows on all pages together
     * @param callable(int, int): array $getRows Gets the offset and the limit, and returns the rows
     */
    protected function asTableData(int $total, callable $getRows): Response
    {
        $this->requireAcceptsJson();

        // Cap the page size, so nobody can load the whole table in one request.
        $perPage = min(100, max(1, (int)$this->request->getParam('per_page', 50)));
        // A search on page 3 may find only one page. Without this, the table would look empty.
        $lastPage = max(1, (int)ceil($total / $perPage));
        $page = min($lastPage, max(1, (int)$this->request->getParam('page', 1)));

        return $this->asJson([
            'pagination' => AdminTable::paginationLinks($page, $total, $perPage),
            'data' => $getRows(($page - 1) * $perPage, $perPage),
        ]);
    }

    /** The status of a campaign for a Craft.VueAdminTable: a coloured dot and the name. */
    protected function createStatusCell(Campaign $campaign): string
    {
        return Html::tag('span', '', [
            'class' => ['status', self::CAMPAIGN_STATUS_COLORS[$campaign->status]],
        ]) . Html::encode(Craft::t('newsletter-plugin', Campaign::STATUSES[$campaign->status]));
    }

    /**
     * The lists to choose from in a form. Empty for an edition without lists,
     * and for a site that has none yet.
     *
     * @return SubscriberList[]
     */
    protected function getListsForField(): array
    {
        $plugin = Plugin::getInstance();

        return $plugin->getFeatures()->isEnabled(Feature::LISTS) ? $plugin->getLists()->getLists() : [];
    }

    /**
     * @throws ForbiddenHttpException if the edition doesn't include segments
     * @throws NotFoundHttpException
     */
    protected function findSegment(int $id): Segment
    {
        $plugin = Plugin::getInstance();
        $plugin->getFeatures()->requireEnabled(Feature::SEGMENTS);

        return $plugin->getSegments()->getSegmentById($id)
            ?? throw new NotFoundHttpException('Segment not found');
    }
}
