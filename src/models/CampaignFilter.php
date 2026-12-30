<?php

namespace local\newsletterplugin\models;

use DateTime;

/**
 * Which sent campaigns to read. Every part that is set leaves fewer of them,
 * and without any part it means all of them.
 */
class CampaignFilter
{
    public function __construct(
        /** One of the statuses in Campaign. */
        public ?string $status = null,
        /** A part of the campaign's name, or of its list or segment. */
        public ?string $search = null,
        public ?DateTime $sentSince = null,
        /** Campaigns from this exact time on are left out. */
        public ?DateTime $sentBefore = null,
    ) {
    }
}
