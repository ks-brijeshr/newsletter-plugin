<?php

namespace local\newsletterplugin\controllers;

use craft\web\Controller;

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
}
