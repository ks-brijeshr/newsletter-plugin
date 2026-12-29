<?php

namespace local\newsletterplugin\models;

use Craft;
use craft\base\Model;
use local\newsletterplugin\records\CampaignRecord;
use local\newsletterplugin\records\SubscriberListRecord;
use yii\validators\ExistValidator;

/**
 * One condition of a segment, such as "Added before 1 December".
 *
 * A new type also needs a rule here, its SQL in Segments::createSqlCondition(),
 * and an option in segments/_condition.twig.
 */
class SegmentCondition extends Model
{
    public const ADDED_IN_LAST_DAYS = 'addedInLastDays';
    public const ADDED_BEFORE = 'addedBefore';
    public const ADDED_SINCE = 'addedSince';
    public const ON_LIST = 'onList';
    public const NOT_ON_LIST = 'notOnList';
    public const GOT_CAMPAIGN = 'gotCampaign';
    public const DID_NOT_GET_CAMPAIGN = 'didNotGetCampaign';

    public ?string $type = null;

    /** Depends on the type: a number of days, a date such as "2026-12-01", or the ID of a list or campaign. */
    public ?string $value = null;

    public function attributeLabels(): array
    {
        return [
            'value' => match ($this->type) {
                self::ADDED_IN_LAST_DAYS => Craft::t('newsletter-plugin', 'Number of days'),
                self::ADDED_BEFORE, self::ADDED_SINCE => Craft::t('newsletter-plugin', 'Date'),
                self::ON_LIST, self::NOT_ON_LIST => Craft::t('newsletter-plugin', 'List'),
                default => Craft::t('newsletter-plugin', 'Campaign'),
            },
        ];
    }

    protected function defineRules(): array
    {
        return [
            [['value'], 'trim'],
            [['type', 'value'], 'required'],
            [['type'], 'in', 'range' => [
                self::ADDED_IN_LAST_DAYS,
                self::ADDED_BEFORE,
                self::ADDED_SINCE,
                self::ON_LIST,
                self::NOT_ON_LIST,
                self::GOT_CAMPAIGN,
                self::DID_NOT_GET_CAMPAIGN,
            ]],
            [['value'], 'integer', 'min' => 1, 'max' => 36500, 'when' => $this->hasType(self::ADDED_IN_LAST_DAYS)],
            [['value'], 'date', 'format' => 'php:Y-m-d', 'when' => $this->hasType(self::ADDED_BEFORE, self::ADDED_SINCE)],
            // An ID must be only a number, because MySQL would read "1abc" as 1.
            [['value'], 'integer', 'when' => $this->hasType(self::ON_LIST, self::NOT_ON_LIST, self::GOT_CAMPAIGN, self::DID_NOT_GET_CAMPAIGN)],
            [
                ['value'],
                ExistValidator::class,
                'targetClass' => SubscriberListRecord::class,
                'targetAttribute' => 'id',
                'message' => Craft::t('newsletter-plugin', 'This list was deleted in the meantime. Choose another one.'),
                'when' => $this->hasType(self::ON_LIST, self::NOT_ON_LIST),
            ],
            [
                ['value'],
                ExistValidator::class,
                'targetClass' => CampaignRecord::class,
                'targetAttribute' => 'id',
                'message' => Craft::t('newsletter-plugin', 'This campaign was deleted in the meantime. Choose another one.'),
                'when' => $this->hasType(self::GOT_CAMPAIGN, self::DID_NOT_GET_CAMPAIGN),
            ],
        ];
    }

    /** A check for the "when" of a rule. */
    private function hasType(string ...$types): callable
    {
        return fn(self $condition) => in_array($condition->type, $types, true);
    }
}
