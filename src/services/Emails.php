<?php

namespace local\newsletterplugin\services;

use Craft;
use craft\helpers\Template;
use local\newsletterplugin\models\Campaign;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\Plugin;
use Symfony\Component\Mime\Exception\RfcComplianceException;
use yii\base\Component;

/**
 * Sends the plugin's emails, with the site's own mail settings.
 *
 * The email to confirm an address is a Craft system message, like the one to reset a
 * password. So it uses the site's design, and an admin can change its text. A campaign
 * isn't, because its HTML is already the whole email.
 */
class Emails extends Component
{
    private const CONFIRMATION_KEY = 'newsletter_confirm_subscription';

    /** Seconds until the same person can get another confirmation email. */
    private const CONFIRMATION_INTERVAL = 600;

    /**
     * The default texts, in the form Craft expects. Plugin registers them.
     *
     * The first name isn't used, because anyone can type anything into the form.
     * We would send their text to a stranger.
     */
    public function getSystemMessages(): array
    {
        return [
            [
                'key' => self::CONFIRMATION_KEY,
                'heading' => Craft::t('newsletter-plugin', 'When someone fills in a subscribe form with double opt-in:'),
                'subject' => Craft::t('newsletter-plugin', 'Confirm your subscription'),
                'body' => Craft::t('newsletter-plugin', "Hello,\n\nThank you for subscribing to the newsletter of {{systemName}}. Please confirm your email:\n\n[Confirm my email]({{link}})\n\nIf you didn’t ask for this, just ignore this email. You won’t get our newsletter."),
            ],
        ];
    }

    /**
     * Sends someone the link to confirm their email.
     *
     * @return bool false if it couldn't be sent. Craft's log has the reason.
     */
    public function sendConfirmation(Subscriber $subscriber): bool
    {
        $cache = Craft::$app->getCache();
        $cacheKey = "newsletter-plugin:confirmation:$subscriber->id";

        // Anyone can type someone else's email into the form again and again. This keeps
        // us from filling that inbox. The link in the first email still works.
        if (!$cache->add($cacheKey, true, self::CONFIRMATION_INTERVAL)) {
            return true;
        }

        $isSent = Craft::$app->getMailer()
            ->composeFromKey(self::CONFIRMATION_KEY, ['link' => Template::raw($subscriber->getConfirmUrl())])
            ->setTo($subscriber->email)
            ->send();

        if (!$isSent) {
            // So the person can try again right away.
            $cache->delete($cacheKey);
        }

        return $isSent;
    }

    /**
     * Sends a campaign to one person, with their own name and unsubscribe link in it.
     *
     * @param Campaign $campaign Must be valid in SCENARIO_TEST or SCENARIO_SEND
     * @return bool false if it couldn't be sent. Craft's log has the reason.
     */
    public function sendCampaign(Campaign $campaign, Subscriber $subscriber): bool
    {
        $mergeTags = Plugin::getInstance()->getMergeTags();

        try {
            return Craft::$app->getMailer()
                ->compose()
                ->setTo($subscriber->email)
                ->setSubject($mergeTags->replaceInText($campaign->subject, $subscriber, $campaign->uid))
                ->setHtmlBody($mergeTags->replaceInHtml($campaign->body, $subscriber, $campaign->uid))
                ->send();
        } catch (RfcComplianceException $e) {
            // Craft's email check accepts a few addresses that the mail library refuses.
            // One of them must not stop the campaign for everyone else.
            Craft::$app->getErrorHandler()->logException($e);

            return false;
        }
    }
}
