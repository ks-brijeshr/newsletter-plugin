<?php

namespace local\newsletterplugin\web\assets\campaign;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * JavaScript and CSS for the page to write a campaign.
 */
class CampaignAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';

    /** Load after Craft's own scripts, because the preview uses Craft's Garnish library. */
    public $depends = [
        CpAsset::class,
    ];

    public $js = [
        'campaign.js',
    ];

    public $css = [
        'campaign.css',
    ];
}
