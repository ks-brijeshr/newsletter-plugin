<?php

namespace local\newsletterplugin\web\assets\dashboard;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * JavaScript and CSS for the dashboard.
 */
class DashboardAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';

    /** Load after Craft's own scripts, because the graph is made with Craft.charts. */
    public $depends = [
        CpAsset::class,
    ];

    public $js = [
        'dashboard.js',
    ];

    public $css = [
        'dashboard.css',
    ];
}
