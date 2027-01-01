<?php

namespace local\newsletterplugin;

use Craft;
use craft\base\Model;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterEmailMessagesEvent;
use craft\events\RegisterTemplateRootsEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\services\SystemMessages;
use craft\web\UrlManager;
use craft\web\View;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Settings;
use local\newsletterplugin\services\Campaigns;
use local\newsletterplugin\services\CampaignSender;
use local\newsletterplugin\services\Dashboard;
use local\newsletterplugin\services\Emails;
use local\newsletterplugin\services\Features;
use local\newsletterplugin\services\Images;
use local\newsletterplugin\services\Lists;
use local\newsletterplugin\services\MergeTags;
use local\newsletterplugin\services\Payments;
use local\newsletterplugin\services\PayPal;
use local\newsletterplugin\services\Reports;
use local\newsletterplugin\services\Segments;
use local\newsletterplugin\services\SubscriberCsv;
use local\newsletterplugin\services\Subscribers;
use yii\base\Event;

/**
 * Newsletter Plugin.
 *
 * Craft creates one instance of this class on every request and calls init().
 * This class only connects the parts together; the real work is in the services.
 *
 * @property-read Campaigns $campaigns
 * @property-read CampaignSender $campaignSender
 * @property-read Dashboard $dashboard
 * @property-read Emails $emails
 * @property-read Features $features
 * @property-read Images $images
 * @property-read Lists $lists
 * @property-read MergeTags $mergeTags
 * @property-read Payments $payments
 * @property-read PayPal $payPal
 * @property-read Reports $reports
 * @property-read Segments $segments
 * @property-read SubscriberCsv $subscriberCsv
 * @property-read Subscribers $subscribers
 * @method Settings getSettings()
 */
class Plugin extends BasePlugin
{
    public const EDITION_LITE = 'lite';
    public const EDITION_PRO = 'pro';

    /** Version of the plugin's database tables. Raise it with every new migration. */
    public string $schemaVersion = '1.9.0';

    /** Adds the plugin to the control panel's main menu. */
    public bool $hasCpSection = true;

    /** Adds the settings page under Settings → Plugins. */
    public bool $hasCpSettings = true;

    /**
     * The plugin's editions, from lowest to highest. Craft compares editions
     * by their position in this list, so the order matters.
     *
     * Until the plugin is installed, Lite is the only one. With two editions,
     * Craft's terminal installer asks which one to use, and anyone could
     * answer Pro without paying.
     */
    public static function editions(): array
    {
        $isInstalled = Craft::$app->getPlugins()->getStoredPluginInfo('newsletter-plugin') !== null;

        return $isInstalled
            ? [self::EDITION_LITE, self::EDITION_PRO]
            : [self::EDITION_LITE];
    }

    /** Registers the plugin's services. */
    public static function config(): array
    {
        return [
            'components' => [
                'campaigns' => Campaigns::class,
                'campaignSender' => CampaignSender::class,
                'dashboard' => Dashboard::class,
                'emails' => Emails::class,
                'features' => Features::class,
                'images' => Images::class,
                'lists' => Lists::class,
                'mergeTags' => MergeTags::class,
                'payments' => Payments::class,
                'payPal' => PayPal::class,
                'reports' => Reports::class,
                'segments' => Segments::class,
                'subscriberCsv' => SubscriberCsv::class,
                'subscribers' => Subscribers::class,
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        $this->registerCpRoutes();
        $this->registerSitePages();
        $this->registerSystemMessages();
    }

    public function getCampaigns(): Campaigns
    {
        return $this->get('campaigns');
    }

    public function getCampaignSender(): CampaignSender
    {
        return $this->get('campaignSender');
    }

    public function getDashboard(): Dashboard
    {
        return $this->get('dashboard');
    }

    public function getEmails(): Emails
    {
        return $this->get('emails');
    }

    public function getFeatures(): Features
    {
        return $this->get('features');
    }

    public function getImages(): Images
    {
        return $this->get('images');
    }

    public function getLists(): Lists
    {
        return $this->get('lists');
    }

    public function getMergeTags(): MergeTags
    {
        return $this->get('mergeTags');
    }

    public function getPayments(): Payments
    {
        return $this->get('payments');
    }

    public function getPayPal(): PayPal
    {
        return $this->get('payPal');
    }

    public function getReports(): Reports
    {
        return $this->get('reports');
    }

    public function getSegments(): Segments
    {
        return $this->get('segments');
    }

    public function getSubscriberCsv(): SubscriberCsv
    {
        return $this->get('subscriberCsv');
    }

    public function getSubscribers(): Subscribers
    {
        return $this->get('subscribers');
    }

    /** The plugin's menu item and the pages under it. */
    public function getCpNavItem(): ?array
    {
        $item = parent::getCpNavItem();

        if ($this->getFeatures()->isEnabled(Feature::DASHBOARD)) {
            $item['subnav']['dashboard'] = [
                'label' => Craft::t('newsletter-plugin', 'Dashboard'),
                'url' => 'newsletter-plugin',
            ];
        }

        if ($this->getFeatures()->isEnabled(Feature::CAMPAIGNS)) {
            $item['subnav']['campaigns'] = [
                'label' => Craft::t('newsletter-plugin', 'Campaigns'),
                'url' => 'newsletter-plugin/campaigns',
            ];
        }

        if ($this->getFeatures()->isEnabled(Feature::SUBSCRIBERS)) {
            $item['subnav']['subscribers'] = [
                'label' => Craft::t('newsletter-plugin', 'Subscribers'),
                'url' => 'newsletter-plugin/subscribers',
            ];
        }

        if ($this->getFeatures()->isEnabled(Feature::LISTS)) {
            $item['subnav']['lists'] = [
                'label' => Craft::t('newsletter-plugin', 'Lists'),
                'url' => 'newsletter-plugin/lists',
            ];
        }

        // Always there. Without the feature, the page explains it and offers the upgrade.
        $item['subnav']['segments'] = [
            'label' => Craft::t('newsletter-plugin', 'Segments'),
            'url' => 'newsletter-plugin/segments',
        ];

        if ($this->getFeatures()->isEnabled(Feature::REPORTS)) {
            $item['subnav']['reports'] = [
                'label' => Craft::t('newsletter-plugin', 'Reports'),
                'url' => 'newsletter-plugin/reports',
            ];
        }

        if ($this->getFeatures()->canUpgrade()) {
            // Opens a popup, not a page. Craft's menu only has links, so upgrade.js looks for this address.
            $item['subnav']['upgrade'] = [
                'label' => Craft::t('newsletter-plugin', 'Upgrade plan'),
                'url' => 'newsletter-plugin#upgrade-plan',
            ];
        }

        return $item;
    }

    protected function createSettingsModel(): ?Model
    {
        return new Settings();
    }

    protected function settingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate('newsletter-plugin/_settings', [
            'settings' => $this->getSettings(),
            'volumes' => $this->getImages()->getPublicVolumes(),
            'canUseEditor' => $this->getFeatures()->isEnabled(Feature::EMAIL_EDITOR),
        ]);
    }

    /** Connects control panel URLs to controller actions. */
    private function registerCpRoutes(): void
    {
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function(RegisterUrlRulesEvent $event) {
                $event->rules['newsletter-plugin'] = 'newsletter-plugin/dashboard/index';
                // PayPal sends the buyer back to these two.
                $event->rules['newsletter-plugin/payments/complete'] = 'newsletter-plugin/payments/complete';
                $event->rules['newsletter-plugin/payments/cancel'] = 'newsletter-plugin/payments/cancel';
                $event->rules['newsletter-plugin/campaigns'] = 'newsletter-plugin/campaigns/index';
                $event->rules['newsletter-plugin/campaigns/new'] = 'newsletter-plugin/campaigns/edit';
                $event->rules['newsletter-plugin/campaigns/<campaignId:\d+>'] = 'newsletter-plugin/campaigns/edit';
                $event->rules['newsletter-plugin/subscribers'] = 'newsletter-plugin/subscribers/index';
                $event->rules['newsletter-plugin/subscribers/new'] = 'newsletter-plugin/subscribers/edit';
                $event->rules['newsletter-plugin/subscribers/import'] = 'newsletter-plugin/subscribers/import';
                $event->rules['newsletter-plugin/subscribers/export'] = 'newsletter-plugin/subscribers/export';
                $event->rules['newsletter-plugin/subscribers/<subscriberId:\d+>'] = 'newsletter-plugin/subscribers/edit';
                $event->rules['newsletter-plugin/lists'] = 'newsletter-plugin/lists/index';
                $event->rules['newsletter-plugin/lists/new'] = 'newsletter-plugin/lists/edit';
                $event->rules['newsletter-plugin/lists/<listId:\d+>'] = 'newsletter-plugin/lists/edit';
                $event->rules['newsletter-plugin/segments'] = 'newsletter-plugin/segments/index';
                $event->rules['newsletter-plugin/segments/new'] = 'newsletter-plugin/segments/edit';
                $event->rules['newsletter-plugin/segments/<segmentId:\d+>'] = 'newsletter-plugin/segments/view';
                $event->rules['newsletter-plugin/segments/<segmentId:\d+>/edit'] = 'newsletter-plugin/segments/edit';
                $event->rules['newsletter-plugin/reports'] = 'newsletter-plugin/reports/index';
                $event->rules['newsletter-plugin/reports/export'] = 'newsletter-plugin/reports/export';
            }
        );
    }

    /** Connects the plugin's pages and templates to the website. */
    private function registerSitePages(): void
    {
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_SITE_URL_RULES,
            function(RegisterUrlRulesEvent $event) {
                $event->rules['newsletter/subscribe/<listUid:{uid}>'] = ['template' => 'newsletter-plugin/_subscribe-page'];
                // The links in emails. See Subscriber::getConfirmUrl() and getUnsubscribeUrl().
                $event->rules['newsletter/confirm/<subscriberUid:{uid}>'] = ['template' => 'newsletter-plugin/_confirm-page'];
                $event->rules['newsletter/unsubscribe/<subscriberUid:{uid}>'] = ['template' => 'newsletter-plugin/_unsubscribe-page'];
                $event->rules['newsletter/unsubscribe/<subscriberUid:{uid}>/<campaignUid:{uid}>'] = ['template' => 'newsletter-plugin/_unsubscribe-page'];
                // Without ".png", because many web servers look for a file on the disk then.
                $event->rules['newsletter/icons/<name:\w+>'] = 'newsletter-plugin/icons/show';
            }
        );

        // Lets the website include the plugin's _site templates, and only those.
        Event::on(
            View::class,
            View::EVENT_REGISTER_SITE_TEMPLATE_ROOTS,
            function(RegisterTemplateRootsEvent $event) {
                $event->roots['newsletter-plugin'] = $this->getBasePath() . '/templates/_site';
            }
        );
    }

    /** Adds the plugin's emails to Craft's own, under Utilities → System Messages. */
    private function registerSystemMessages(): void
    {
        Event::on(
            SystemMessages::class,
            SystemMessages::EVENT_REGISTER_MESSAGES,
            function(RegisterEmailMessagesEvent $event) {
                array_push($event->messages, ...$this->getEmails()->getSystemMessages());
            }
        );
    }
}
