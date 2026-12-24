<?php

namespace local\newsletterplugin\editions;

/**
 * Names of the things an edition can limit by number.
 *
 * Use a Limit when both editions have the feature but one gets more of it.
 * Use a Feature when an edition either has it or doesn't.
 */
final class Limit
{
    /** How many subscriber lists a site can have. */
    public const LISTS = 'lists';

    /** Shown when the limit is reached. */
    public const REACHED_MESSAGES = [
        self::LISTS => 'The {edition} edition allows up to {max} lists.',
    ];

    /** Shown in the upgrade popup when Pro removes the limit. */
    public const UNLIMITED_LABELS = [
        self::LISTS => 'Unlimited lists',
    ];
}
