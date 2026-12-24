<?php

namespace local\newsletterplugin\controllers;

use local\newsletterplugin\editions\EditionMap;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\editions\Limit;
use local\newsletterplugin\Plugin;
use yii\web\Response;

/**
 * The plugin's first control panel page: which edition is active and what it includes.
 */
class OverviewController extends BaseCpController
{
    public function actionIndex(): Response
    {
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
            'edition' => $plugin->getFeatures()->getEdition(),
            'features' => $features,
            'listLimit' => $plugin->getFeatures()->getLimit(Limit::LISTS),
        ]);
    }
}
