<?php

namespace local\newsletterplugin\web\assets\livecampaigns;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * JavaScript that updates the status and the numbers of campaigns while their emails go out.
 */
class LiveCampaignsAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';

    /** Load after Craft's own scripts, because it uses Craft.sendActionRequest(). */
    public $depends = [
        CpAsset::class,
    ];

    public $js = [
        'live-campaigns.js',
    ];
}
