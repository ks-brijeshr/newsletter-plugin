<?php

namespace local\newsletterplugin\controllers;

use craft\web\Controller;

/**
 * Base for the controllers that visitors of the website use.
 */
abstract class BaseSiteController extends Controller
{
    /** Visitors don't log in. */
    protected array|bool|int $allowAnonymous = self::ALLOW_ANONYMOUS_LIVE;

    /** A posted value. Anything that isn't text, such as email[]=x, counts as empty. */
    protected function getText(string $name): string
    {
        $value = $this->request->getBodyParam($name);

        return is_string($value) ? $value : '';
    }
}
