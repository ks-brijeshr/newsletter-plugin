<?php

namespace local\newsletterplugin\controllers;

use local\newsletterplugin\Plugin;
use yii\web\Response;

/**
 * The plugin's first control panel page: what Lite and Pro include, and which one this site has.
 */
class OverviewController extends BaseCpController
{
    public function actionIndex(): Response
    {
        $features = Plugin::getInstance()->getFeatures();

        return $this->renderTemplate('newsletter-plugin/_overview', [
            'hasPro' => !$features->canUpgrade(),
            'liteBenefits' => $features->getBenefits(Plugin::EDITION_LITE),
            'proBenefits' => $features->getBenefits(Plugin::EDITION_PRO),
        ]);
    }
}
