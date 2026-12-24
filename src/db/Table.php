<?php

namespace local\newsletterplugin\db;

/**
 * Names of the plugin's database tables, in one place.
 *
 * Craft replaces {{% ... }} with the site's table prefix.
 */
final class Table
{
    public const PAYMENTS = '{{%newsletterplugin_payments}}';
    public const SUBSCRIBERS = '{{%newsletterplugin_subscribers}}';
}
