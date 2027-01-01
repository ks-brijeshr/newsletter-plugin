<?php

namespace local\newsletterplugin\services;

use Craft;
use local\newsletterplugin\editions\EditionMap;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\editions\Limit;
use local\newsletterplugin\Plugin;
use yii\base\Component;
use yii\base\InvalidArgumentException;
use yii\web\ForbiddenHttpException;

/**
 * Answers one question for the whole plugin: "can this site use X?"
 *
 * Controllers, services, queue jobs and templates all ask this service.
 * It reads the rules from EditionMap and compares them with the edition
 * the site can use.
 *
 * PHP:  Plugin::getInstance()->getFeatures()->isEnabled(Feature::CSV_EXPORT)
 * Twig: plugin('newsletter-plugin').features.isEnabled('csvExport')
 */
class Features extends Component
{
    /**
     * The edition this site can really use.
     *
     * The edition saved in Craft is only a setting: a terminal command or an edited
     * config file can change it to Pro. So Pro also needs a completed payment.
     *
     * A plugin sold in Craft's Plugin Store doesn't need this check. Craft
     * itself compares the edition with the license that was bought.
     */
    public function getEdition(): string
    {
        $plugin = Plugin::getInstance();
        $isPro = $plugin->edition === Plugin::EDITION_PRO && $plugin->getPayments()->hasCompletedPayment();

        return $isPro ? Plugin::EDITION_PRO : Plugin::EDITION_LITE;
    }

    /**
     * Whether the current edition includes a feature.
     * Use it to show or hide something, such as a button.
     */
    public function isEnabled(string $feature): bool
    {
        return $this->getMinimumEdition($feature) === Plugin::EDITION_LITE
            || $this->getEdition() === Plugin::EDITION_PRO;
    }

    /**
     * Stops the request with a 403 error if the current edition doesn't include a feature.
     *
     * Call it at the top of a controller action. Hiding the button is not
     * enough, because anyone can still open the URL directly.
     *
     * @throws ForbiddenHttpException
     */
    public function requireEnabled(string $feature): void
    {
        if ($this->isEnabled($feature)) {
            return;
        }

        throw new ForbiddenHttpException(Craft::t('newsletter-plugin', 'Upgrade to {edition} to use this feature: {feature}.', [
            'feature' => Craft::t('newsletter-plugin', Feature::LABELS[$feature]),
            'edition' => ucfirst($this->getMinimumEdition($feature)),
        ]));
    }

    /**
     * The lowest edition that includes a feature.
     *
     * @throws InvalidArgumentException if the feature isn't in EditionMap. A typo must
     * fail loudly here, otherwise it could unlock a paid feature without anyone noticing.
     */
    public function getMinimumEdition(string $feature): string
    {
        return EditionMap::FEATURES[$feature]
            ?? throw new InvalidArgumentException("Unknown feature: $feature");
    }

    /** Whether the site can still upgrade, so pages know when to offer Pro. */
    public function canUpgrade(): bool
    {
        return $this->getEdition() !== Plugin::EDITION_PRO;
    }

    /**
     * What an edition adds to the one below it, for the overview page and the upgrade popup.
     * Read from EditionMap, so both stay right when a feature moves.
     *
     * @return array<int, array{label: string, description: string, max: ?int}> max is the
     * highest number the edition allows, or null if there is no limit
     */
    public function getBenefits(string $edition): array
    {
        $benefits = [];

        foreach (array_keys(EditionMap::LIMITS) as $limit) {
            $isLimitedInLite = $this->getLimitForEdition($limit, Plugin::EDITION_LITE) !== null;

            if ($edition === Plugin::EDITION_PRO && $isLimitedInLite && $this->getLimitForEdition($limit, $edition) === null) {
                $benefits[] = [
                    'label' => Limit::UNLIMITED_LABELS[$limit],
                    'description' => Limit::UNLIMITED_DESCRIPTIONS[$limit],
                    'max' => null,
                ];
            }
        }

        foreach (EditionMap::FEATURES as $feature => $minimumEdition) {
            if ($minimumEdition === $edition) {
                $benefits[] = [
                    'label' => Feature::LABELS[$feature],
                    'description' => Feature::DESCRIPTIONS[$feature],
                    'max' => EditionMap::LIMITS[$feature][$edition] ?? null,
                ];
            }
        }

        return $benefits;
    }

    /** The highest number the current edition allows, or null for unlimited. */
    public function getLimit(string $limit): ?int
    {
        return $this->getLimitForEdition($limit, $this->getEdition());
    }

    /**
     * Whether one more item can be created when $currentCount already exist.
     *
     * Only creating is blocked. A site that goes from Pro back to Lite keeps
     * everything above the limit, because changing edition must never lose data.
     */
    public function canAddMore(string $limit, int $currentCount): bool
    {
        $max = $this->getLimit($limit);

        return $max === null || $currentCount < $max;
    }

    /**
     * Stops the request with a 403 error if the edition doesn't allow one more item.
     *
     * Like requireEnabled(), this protects the URL. Changing the button is not enough.
     *
     * @throws ForbiddenHttpException
     */
    public function requireCanAddMore(string $limit, int $currentCount): void
    {
        if (!$this->canAddMore($limit, $currentCount)) {
            throw new ForbiddenHttpException($this->getLimitMessage($limit));
        }
    }

    /** Explains a reached limit, for example: "The Lite edition allows up to 3 lists." */
    public function getLimitMessage(string $limit): string
    {
        return Craft::t('newsletter-plugin', Limit::REACHED_MESSAGES[$limit], [
            'edition' => ucfirst($this->getEdition()),
            'max' => $this->getLimit($limit),
        ]);
    }

    /**
     * @throws InvalidArgumentException if the limit isn't in EditionMap
     */
    private function getLimitForEdition(string $limit, string $edition): ?int
    {
        $maxByEdition = EditionMap::LIMITS[$limit]
            ?? throw new InvalidArgumentException("Unknown limit: $limit");

        return $maxByEdition[$edition];
    }
}
