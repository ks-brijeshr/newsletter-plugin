<?php

namespace local\newsletterplugin\web\assets\overview;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * CSS for the Lite and Pro cards on the overview page.
 */
class OverviewAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';

    /** Load after Craft's own styles, because these change them. */
    public $depends = [
        CpAsset::class,
    ];

    public $css = [
        'overview.css',
    ];
}
