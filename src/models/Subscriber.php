<?php

namespace local\newsletterplugin\models;

use Craft;
use craft\base\Model;
use craft\validators\UniqueValidator;
use DateTime;
use local\newsletterplugin\records\SubscriberRecord;

/**
 * A person on the mailing list, with the rules their details must follow.
 */
class Subscriber extends Model
{
    /** Gets campaigns. */
    public const STATUS_SUBSCRIBED = 'subscribed';

    /** Asked to stop getting emails. */
    public const STATUS_UNSUBSCRIBED = 'unsubscribed';

    /** Their mail server rejected our email, so the address doesn't work. */
    public const STATUS_BOUNCED = 'bounced';

    /** Blocked by an admin. */
    public const STATUS_SUPPRESSED = 'suppressed';

    /** Every status, with the name shown in the control panel. */
    public const STATUSES = [
        self::STATUS_SUBSCRIBED => 'Subscribed',
        self::STATUS_UNSUBSCRIBED => 'Unsubscribed',
        self::STATUS_BOUNCED => 'Bounced',
        self::STATUS_SUPPRESSED => 'Suppressed',
    ];

    public ?int $id = null;
    public ?string $email = null;
    public ?string $firstName = null;
    public ?string $lastName = null;
    public ?string $phone = null;
    public string $status = self::STATUS_SUBSCRIBED;
    public ?DateTime $dateCreated = null;

    public function attributeLabels(): array
    {
        return [
            'email' => Craft::t('newsletter-plugin', 'Email'),
            'firstName' => Craft::t('newsletter-plugin', 'First name'),
            'lastName' => Craft::t('newsletter-plugin', 'Last name'),
            'phone' => Craft::t('newsletter-plugin', 'Phone'),
            'status' => Craft::t('newsletter-plugin', 'Status'),
        ];
    }

    protected function defineRules(): array
    {
        return [
            [['email', 'firstName', 'lastName', 'phone'], 'trim'],
            // Save an empty optional field as null, not as an empty string.
            [['firstName', 'lastName', 'phone'], 'default', 'value' => null],
            // Lowercase first, so Ana@example.com and ana@example.com count as the same person.
            [['email'], 'filter', 'filter' => 'mb_strtolower', 'skipOnEmpty' => true],
            [['email', 'status'], 'required'],
            [['email'], 'email'],
            [['email', 'firstName', 'lastName'], 'string', 'max' => 255],
            [['phone'], 'string', 'max' => 50],
            [['status'], 'in', 'range' => array_keys(self::STATUSES)],
            [
                ['email'],
                UniqueValidator::class,
                'targetClass' => SubscriberRecord::class,
                'message' => Craft::t('newsletter-plugin', 'This email is already a subscriber.'),
            ],
        ];
    }
}
