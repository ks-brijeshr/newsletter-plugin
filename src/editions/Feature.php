<?php

namespace local\newsletterplugin\editions;

/**
 * Names of the plugin's features.
 *
 * Every feature has a name here, free ones too. The code always asks
 * "is this feature enabled?" and never "is this the Pro edition?", so a
 * feature can change edition without touching the code that uses it.
 *
 * Unsubscribe is left out on purpose: the law requires it in every
 * marketing email, so it must never be possible to lock it.
 */
final class Feature
{
    public const SUBSCRIBERS = 'subscribers';
    public const LISTS = 'lists';
    public const CAMPAIGNS = 'campaigns';
    public const EMAIL_EDITOR = 'emailEditor';
    public const MERGE_TAGS = 'mergeTags';
    public const FORMS = 'forms';
    public const DOUBLE_OPT_IN = 'doubleOptIn';
    public const REPORTS = 'reports';
    public const CSV_IMPORT = 'csvImport';
    public const CSV_EXPORT = 'csvExport';
    public const SEGMENTS = 'segments';
    public const REPORT_FILTERS = 'reportFilters';
    public const REPORT_EXPORT = 'reportExport';

    /** Names shown to people in the control panel. */
    public const LABELS = [
        self::SUBSCRIBERS => 'Subscribers',
        self::LISTS => 'Lists',
        self::CAMPAIGNS => 'Campaigns',
        self::EMAIL_EDITOR => 'Drag & drop editor',
        self::MERGE_TAGS => 'Merge tags',
        self::FORMS => 'Subscribe forms',
        self::DOUBLE_OPT_IN => 'Double opt-in',
        self::REPORTS => 'Campaign reports',
        self::CSV_IMPORT => 'CSV import',
        self::CSV_EXPORT => 'CSV export',
        self::SEGMENTS => 'Send to a segment',
        self::REPORT_FILTERS => 'Report date filter',
        self::REPORT_EXPORT => 'Report export',
    ];
}
