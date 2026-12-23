<?php

namespace local\newsletterplugin\controllers;

use craft\web\Controller;
use local\newsletterplugin\editions\EditionMap;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\editions\Limit;
use local\newsletterplugin\Plugin;
use yii\web\Response;

/**
 * The plugin's first control panel page: which edition is active and what it includes.
 */
class OverviewController extends Controller
{
    public function actionIndex(): Response
    {
        // Craft checks this itself for /admin/newsletter-plugin URLs, but not when the
        // action is called directly through /admin/actions/newsletter-plugin/...
        $this->requirePermission('accessPlugin-newsletter-plugin');

        $plugin = Plugin::getInstance();
        $features = [];

        foreach (EditionMap::FEATURES as $feature => $minimumEdition) {
            $features[] = [
                'label' => Feature::LABELS[$feature],
                'minimumEdition' => $minimumEdition,
                'enabled' => $plugin->getFeatures()->isEnabled($feature),
            ];
        }

        return $this->renderTemplate('newsletter-plugin/_overview', [
            'edition' => $plugin->edition,
            'features' => $features,
            'listLimit' => $plugin->getFeatures()->getLimit(Limit::LISTS),
        ]);
    }
}
