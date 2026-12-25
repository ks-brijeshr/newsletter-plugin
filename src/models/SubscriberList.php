<?php

namespace local\newsletterplugin\models;

use Craft;
use craft\base\Model;
use craft\validators\StringValidator;
use craft\validators\UniqueValidator;
use DateTime;
use local\newsletterplugin\records\SubscriberListRecord;

/**
 * A named group of subscribers, such as "Customers".
 *
 * It isn't called List, because PHP reserves that word.
 */
class SubscriberList extends Model
{
    public ?int $id = null;
    public ?string $name = null;

    /** Whether people who fill in this list's subscribe form must confirm their email. */
    public bool $doubleOptIn = false;

    /** Everyone on the list, whatever their status. */
    public int $subscriberCount = 0;

    public ?DateTime $dateCreated = null;
    public ?string $uid = null;

    public function attributeLabels(): array
    {
        return [
            'name' => Craft::t('newsletter-plugin', 'Name'),
        ];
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
                'targetClass' => SubscriberListRecord::class,
                'message' => Craft::t('newsletter-plugin', 'A list with this name already exists.'),
            ],
        ];
    }
}
