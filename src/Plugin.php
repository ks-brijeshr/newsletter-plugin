<?php

namespace local\newsletterplugin;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterUrlRulesEvent;
use craft\web\UrlManager;
use local\newsletterplugin\services\Features;
use yii\base\Event;

/**
 * Newsletter Plugin.
 *
 * Craft creates one instance of this class on every request and calls init().
 * This class only connects the parts together; the real work is in the services.
 *
 * @property-read Features $features
 */
class Plugin extends BasePlugin
{
    public const EDITION_LITE = 'lite';
    public const EDITION_PRO = 'pro';

    /** Version of the plugin's database tables. Raise it with every new migration. */
    public string $schemaVersion = '1.0.0';

    /** Adds the plugin to the control panel's main menu. */
    public bool $hasCpSection = true;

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
                'features' => Features::class,
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        $this->registerCpRoutes();
    }

    public function getFeatures(): Features
    {
        return $this->get('features');
    }

    /** Connects control panel URLs to controller actions. */
    private function registerCpRoutes(): void
    {
        Event::on(
            UrlManager::class,
            UrlManager::EVENT_REGISTER_CP_URL_RULES,
            function(RegisterUrlRulesEvent $event) {
                $event->rules['newsletter-plugin'] = 'newsletter-plugin/overview/index';
            }
        );
    }
}
