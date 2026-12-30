<?php

namespace local\newsletterplugin\models;

use Craft;
use craft\base\Model;
use craft\helpers\UrlHelper;
use craft\validators\StringValidator;
use craft\validators\UniqueValidator;
use DateTime;
use local\newsletterplugin\records\SubscriberListRecord;
use local\newsletterplugin\records\SubscriberRecord;
use yii\validators\ExistValidator;

/**
 * A person on the mailing list, with the rules their details must follow.
 */
class Subscriber extends Model
{
    /** Gets campaigns. */
    public const STATUS_SUBSCRIBED = 'subscribed';

    /** Filled in a subscribe form with double opt-in, but didn't confirm their email yet. */
    public const STATUS_PENDING = 'pending';

    /** Asked to stop getting emails. */
    public const STATUS_UNSUBSCRIBED = 'unsubscribed';

    /** Their mail server rejected our email, so the address doesn't work. */
    public const STATUS_BOUNCED = 'bounced';

    /** Blocked by an admin. */
    public const STATUS_SUPPRESSED = 'suppressed';

    /** Every status, with the name shown in the control panel. */
    public const STATUSES = [
        self::STATUS_SUBSCRIBED => 'Subscribed',
        self::STATUS_PENDING => 'Pending',
        self::STATUS_UNSUBSCRIBED => 'Unsubscribed',
        self::STATUS_BOUNCED => 'Bounced',
        self::STATUS_SUPPRESSED => 'Suppressed',
    ];

    public ?int $id = null;

    /** Random, so nobody can guess it. It is the secret part of this person's links. */
    public ?string $uid = null;

    public ?string $email = null;
    public ?string $firstName = null;
    public ?string $lastName = null;
    public ?string $phone = null;
    public string $status = self::STATUS_SUBSCRIBED;
    public ?DateTime $dateCreated = null;
    public ?DateTime $dateUpdated = null;

    /**
     * IDs of the lists this person is on. null means they weren't loaded or set,
     * so saving leaves the person's lists as they are.
     *
     * @var int[]|null
     */
    public ?array $listIds = null;

    /**
     * This person's own link to confirm their email. Only for a saved subscriber.
     *
     * Send it only to that email. Opening it is the proof that the address is theirs.
     */
    public function getConfirmUrl(): string
    {
        return UrlHelper::siteUrl("newsletter/confirm/$this->uid");
    }

    /**
     * This person's own link to stop getting campaigns. Only for a saved subscriber.
     *
     * Everyone who has the link can use it, so show it only to this person and to admins.
     *
     * @param string|null $campaignUid The campaign that the link is in, so its report can count it
     */
    public function getUnsubscribeUrl(?string $campaignUid = null): string
    {
        return UrlHelper::siteUrl("newsletter/unsubscribe/$this->uid" . ($campaignUid ? "/$campaignUid" : ''));
    }

    /** False if the person is already subscribed or an admin blocked them. */
    public function canConfirm(): bool
    {
        return !in_array($this->status, [self::STATUS_SUBSCRIBED, self::STATUS_SUPPRESSED], true);
    }

    /** False if the person already unsubscribed or an admin blocked them. */
    public function canUnsubscribe(): bool
    {
        return !in_array($this->status, [self::STATUS_UNSUBSCRIBED, self::STATUS_SUPPRESSED], true);
    }

    public function attributeLabels(): array
    {
        return [
            'email' => Craft::t('newsletter-plugin', 'Email'),
            'firstName' => Craft::t('newsletter-plugin', 'First name'),
            'lastName' => Craft::t('newsletter-plugin', 'Last name'),
            'phone' => Craft::t('newsletter-plugin', 'Phone'),
            'status' => Craft::t('newsletter-plugin', 'Status'),
            'listIds' => Craft::t('newsletter-plugin', 'Lists'),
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
            [['email'], 'string', 'max' => 255],
            // Many MySQL databases can't store emoji. Without this, saving one ends in an error page.
            [['firstName', 'lastName'], StringValidator::class, 'max' => 255, 'disallowMb4' => true],
            [['phone'], StringValidator::class, 'max' => 50, 'disallowMb4' => true],
            [['status'], 'in', 'range' => array_keys(self::STATUSES)],
            [
                ['email'],
                UniqueValidator::class,
                'targetClass' => SubscriberRecord::class,
                'message' => Craft::t('newsletter-plugin', 'This email is already a subscriber.'),
            ],
            // A list can be deleted while someone has this form open.
            [
                ['listIds'],
                ExistValidator::class,
                'targetClass' => SubscriberListRecord::class,
                'targetAttribute' => 'id',
                'allowArray' => true,
                'message' => Craft::t('newsletter-plugin', 'One of the lists was deleted in the meantime. Check the lists and save again.'),
            ],
        ];
    }
}
