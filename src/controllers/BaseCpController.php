<?php

namespace local\newsletterplugin\controllers;

use craft\helpers\AdminTable;
use craft\web\Controller;
use yii\web\Response;

/**
 * Base for all control panel controllers of the plugin.
 */
abstract class BaseCpController extends Controller
{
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

        $page = max(1, (int)$this->request->getParam('page', 1));
        // Cap the page size, so nobody can load the whole table in one request.
        $perPage = min(100, max(1, (int)$this->request->getParam('per_page', 50)));

        return $this->asJson([
            'pagination' => AdminTable::paginationLinks($page, $total, $perPage),
            'data' => $getRows(($page - 1) * $perPage, $perPage),
        ]);
    }
}
