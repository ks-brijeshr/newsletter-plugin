<?php

namespace local\newsletterplugin\db;

/**
 * Names of the plugin's database tables, in one place.
 *
 * Craft replaces {{% ... }} with the site's table prefix.
 */
final class Table
{
    public const CAMPAIGNS = '{{%newsletterplugin_campaigns}}';
    public const LISTS = '{{%newsletterplugin_lists}}';

    /** Which subscriber is on which list. */
    public const LISTS_SUBSCRIBERS = '{{%newsletterplugin_lists_subscribers}}';

    public const PAYMENTS = '{{%newsletterplugin_payments}}';

    /** Who gets which campaign, whether their email was sent, and whether they unsubscribed with it. */
    public const RECIPIENTS = '{{%newsletterplugin_recipients}}';

    public const SEGMENTS = '{{%newsletterplugin_segments}}';
    public const SUBSCRIBERS = '{{%newsletterplugin_subscribers}}';
}
