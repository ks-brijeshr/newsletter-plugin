<?php

namespace local\newsletterplugin\jobs;

use craft\helpers\Queue;
use craft\i18n\Translation;
use craft\queue\BaseJob;
use local\newsletterplugin\Plugin;

/**
 * Sends a campaign in the background, so nobody has to wait for hundreds of emails.
 *
 * One job sends only some of the emails and then adds the next job. Craft's queue
 * stops a job that takes too long, and a long list would take too long for one job.
 */
class SendCampaign extends BaseJob
{
    public int $campaignId;

    public function execute($queue): void
    {
        $plugin = Plugin::getInstance();
        $campaign = $plugin->getCampaigns()->getCampaignById($this->campaignId);

        // Deleting a campaign is the way to stop it.
        if ($campaign === null || !$campaign->isSending()) {
            return;
        }

        $counts = $plugin->getCampaignSender()->getCounts($campaign->id);
        $total = array_sum($counts);
        $done = $total - $counts['waiting'];

        $this->setProgress($queue, $done / max(1, $total), Translation::prep('app', '{step, number} of {total, number}', [
            'step' => $done,
            'total' => $total,
        ]));

        if ($plugin->getCampaignSender()->sendNextBatch($campaign)) {
            Queue::push(new self(['campaignId' => $campaign->id]));
        }
    }

    protected function defaultDescription(): ?string
    {
        return Translation::prep('newsletter-plugin', 'Sending a campaign');
    }
}
