<?php

namespace local\newsletterplugin\models;

/**
 * The numbers of one campaign.
 */
class CampaignReport
{
    public function __construct(
        public Campaign $campaign,
        /** People whose email isn't sent yet. 0 after the campaign is finished. */
        public int $waiting = 0,
        public int $sent = 0,
        public int $failed = 0,
        /** People who used the unsubscribe link in this campaign's email. */
        public int $unsubscribed = 0,
    ) {
    }

    /** Everyone the campaign is for. */
    public function getRecipientCount(): int
    {
        return $this->waiting + $this->sent + $this->failed;
    }
}
