<?php

namespace local\newsletterplugin\models;

use Craft;
use craft\base\Model;
use craft\validators\StringValidator;
use craft\validators\UniqueValidator;
use DateTime;
use local\newsletterplugin\records\SegmentRecord;

/**
 * A group of subscribers who match some conditions, such as "Added in the last 30 days".
 *
 * Unlike on a list, nobody is put into a segment. The conditions are checked every time
 * it is used, so its people are always up to date.
 */
class Segment extends Model
{
    /** Someone must match every condition. */
    public const MATCH_ALL = 'all';

    /** One matching condition is enough. */
    public const MATCH_ANY = 'any';

    public ?int $id = null;
    public ?string $name = null;
    public string $matchType = self::MATCH_ALL;

    /** @var SegmentCondition[] */
    public array $conditions = [];

    public ?DateTime $dateCreated = null;

    public function attributeLabels(): array
    {
        return [
            'name' => Craft::t('newsletter-plugin', 'Name'),
            'conditions' => Craft::t('newsletter-plugin', 'Conditions'),
        ];
    }

    /** Checks every condition, and says which one has a problem. */
    public function validateConditions(string $attribute): void
    {
        foreach ($this->conditions as $index => $condition) {
            if (!$condition->validate()) {
                $this->addError($attribute, Craft::t('newsletter-plugin', 'Condition {number}: {error}', [
                    'number' => $index + 1,
                    'error' => implode(' ', $condition->getErrorSummary(true)),
                ]));
            }
        }
    }

    protected function defineRules(): array
    {
        return [
            [['name'], 'trim'],
            [['name'], 'required'],
            // Many MySQL databases can't store emoji. Without this, saving one ends in an error page.
            [['name'], StringValidator::class, 'max' => 255, 'disallowMb4' => true],
            [
                ['name'],
                UniqueValidator::class,
                'targetClass' => SegmentRecord::class,
                'message' => Craft::t('newsletter-plugin', 'A segment with this name already exists.'),
            ],
            [['matchType'], 'in', 'range' => [self::MATCH_ALL, self::MATCH_ANY]],
            // Without conditions, a segment would mean every subscriber.
            [['conditions'], 'required', 'message' => Craft::t('newsletter-plugin', 'Add at least one condition.')],
            [['conditions'], 'validateConditions'],
        ];
    }
}
