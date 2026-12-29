<?php

namespace local\newsletterplugin\web\assets\segment;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * JavaScript and CSS for the page to edit a segment.
 */
class SegmentAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';

    /** Load after Craft's own styles, because these change them. */
    public $depends = [
        CpAsset::class,
    ];

    public $js = [
        'conditions.js',
    ];

    public $css = [
        'conditions.css',
    ];
}
