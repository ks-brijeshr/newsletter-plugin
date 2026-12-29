<?php

namespace local\newsletterplugin\web\assets\columnmenu;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * JavaScript and CSS for the "View" button of a table. See _components/column-menu.
 */
class ColumnMenuAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';

    /** Load after Craft's own scripts, because dragging uses Craft's Garnish library. */
    public $depends = [
        CpAsset::class,
    ];

    public $js = [
        'column-menu.js',
    ];

    public $css = [
        'column-menu.css',
    ];
}
