<?php

namespace local\newsletterplugin\web\assets\emaileditor;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

/**
 * The drag & drop editor for campaigns.
 *
 * The editor itself is GrapesJS, a free library. Its files are in dist/grapesjs and are
 * never changed, so a new version can simply replace them. The other files are our code.
 */
class EmailEditorAsset extends AssetBundle
{
    public $sourcePath = __DIR__ . '/dist';

    /** Load after Craft's own scripts, because the editor uses Craft's popups. */
    public $depends = [
        CpAsset::class,
    ];

    public $js = [
        'grapesjs/grapes.min.js',
        // A module, so it can load the other files itself.
        ['email-editor.js', 'type' => 'module'],
    ];

    public $css = [
        'grapesjs/grapes.min.css',
        'email-editor.css',
    ];
}
