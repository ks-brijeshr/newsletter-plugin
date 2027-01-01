<?php

namespace local\newsletterplugin\editions;

use local\newsletterplugin\Plugin;

/**
 * Decides what is free and what is paid.
 *
 * THIS IS THE ONLY FILE TO EDIT when a feature moves between Lite and Pro.
 *
 * Example: to make CSV export free, change its line to
 *     Feature::CSV_EXPORT => Plugin::EDITION_LITE,
 */
final class EditionMap
{
    /**
     * The lowest edition that includes each feature.
     * Higher editions always include everything from the lower ones.
     */
    public const FEATURES = [
        // Free
        Feature::DASHBOARD => Plugin::EDITION_LITE,
        Feature::SUBSCRIBERS => Plugin::EDITION_LITE,
        Feature::LISTS => Plugin::EDITION_LITE,
        Feature::CAMPAIGNS => Plugin::EDITION_LITE,
        Feature::MERGE_TAGS => Plugin::EDITION_LITE,
        Feature::FORMS => Plugin::EDITION_LITE,
        Feature::DOUBLE_OPT_IN => Plugin::EDITION_LITE,
        Feature::REPORTS => Plugin::EDITION_LITE,

        // Paid
        Feature::EMAIL_EDITOR => Plugin::EDITION_PRO,
        Feature::CSV_IMPORT => Plugin::EDITION_PRO,
        Feature::CSV_EXPORT => Plugin::EDITION_PRO,
        Feature::SEGMENTS => Plugin::EDITION_PRO,
        Feature::REPORT_FILTERS => Plugin::EDITION_PRO,
        Feature::REPORT_EXPORT => Plugin::EDITION_PRO,
    ];

    /**
     * The highest number allowed in each edition. null means unlimited.
     */
    public const LIMITS = [
        Limit::LISTS => [
            Plugin::EDITION_LITE => 3,
            Plugin::EDITION_PRO => null,
        ],
    ];
}
