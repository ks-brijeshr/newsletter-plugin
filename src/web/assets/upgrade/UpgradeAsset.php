<?php

namespace local\newsletterplugin\web\assets\upgrade;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * JavaScript and CSS for the "Upgrade to Pro" popup.
 */
class UpgradeAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';

    /** Load after Craft's own scripts, because the popup uses Craft's Garnish library. */
    public $depends = [
        CpAsset::class,
    ];

    public $js = [
        'upgrade.js',
    ];

    public $css = [
        'upgrade.css',
    ];
}
