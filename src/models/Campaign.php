<?php

namespace local\newsletterplugin\models;

use Craft;
use craft\base\Model;
use craft\validators\StringValidator;
use DateTime;
use local\newsletterplugin\Plugin;
use local\newsletterplugin\records\SubscriberListRecord;
use yii\validators\ExistValidator;

/**
 * One newsletter: what it says and who gets it.
 */
class Campaign extends Model
{
    /** For a test email: the subject and the HTML must be complete. */
    public const SCENARIO_TEST = 'test';

    /** For everyone on the list: also needs the list and the unsubscribe link. */
    public const SCENARIO_SEND = 'send';

    /** Still being written. Nobody got it yet. */
    public const STATUS_DRAFT = 'draft';

    /** The emails are going out in the background. */
    public const STATUS_SENDING = 'sending';

    public const STATUS_SENT = 'sent';

    /** Every status, with the name shown in the control panel. */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SENDING => 'Sending',
        self::STATUS_SENT => 'Sent',
    ];

    public ?int $id = null;

    /** Only for the control panel. Subscribers see the subject. */
    public ?string $name = null;

    public ?string $subject = null;

    /** The email as HTML. */
    public ?string $body = null;

    /** The list that gets the campaign. null if it isn't chosen yet, or was deleted. */
    public ?int $listId = null;

    /** Read together with the campaign, to show it. Changing it does nothing. */
    public ?string $listName = null;

    public string $status = self::STATUS_DRAFT;
    public ?DateTime $dateCreated = null;

    /** When the last email went out. null until then. */
    public ?DateTime $dateSent = null;

    /** Only a draft can be changed. After that, everyone must get the same email. */
    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isSending(): bool
    {
        return $this->status === self::STATUS_SENDING;
    }

    public function attributeLabels(): array
    {
        return [
            'name' => Craft::t('newsletter-plugin', 'Name'),
            'subject' => Craft::t('newsletter-plugin', 'Subject'),
            'body' => Craft::t('newsletter-plugin', 'Content'),
            'listId' => Craft::t('newsletter-plugin', 'List'),
        ];
    }

    /** Refuses merge tags with a mistake, because everyone would see them in their email. */
    public function validateMergeTags(string $attribute): void
    {
        $invalidTags = Plugin::getInstance()->getMergeTags()->findInvalidTags($this->$attribute);

        if ($invalidTags) {
            $this->addError($attribute, Craft::t('newsletter-plugin', '{attribute} has merge tags that don’t work: {tags}', [
                'attribute' => $this->getAttributeLabel($attribute),
                'tags' => implode(', ', $invalidTags),
            ]));
        }
    }

    /** The law requires a way to unsubscribe in every newsletter. */
    public function validateUnsubscribeLink(string $attribute): void
    {
        if (!Plugin::getInstance()->getMergeTags()->hasUnsubscribeTag($this->$attribute)) {
            $this->addError($attribute, Craft::t('newsletter-plugin', 'Add a link with the merge tag {tag}, so people can unsubscribe.', [
                'tag' => '{{ unsubscribe_url }}',
            ]));
        }
    }

    /** A draft needs only a name, so it can be saved before it is finished. */
    protected function defineRules(): array
    {
        return [
            [['name', 'subject', 'body'], 'trim'],
            [['subject', 'body'], 'default', 'value' => null],
            [['name'], 'required'],
            // Emoji work in the subject and the body. See Campaigns::saveCampaign().
            [['name'], StringValidator::class, 'max' => 255, 'disallowMb4' => true],
            [['subject'], 'string', 'max' => 255],
            [['subject', 'body'], 'required', 'on' => [self::SCENARIO_TEST, self::SCENARIO_SEND]],
            [['subject', 'body'], 'validateMergeTags', 'on' => [self::SCENARIO_TEST, self::SCENARIO_SEND]],
            [['listId'], 'required', 'on' => self::SCENARIO_SEND],
            [['body'], 'validateUnsubscribeLink', 'on' => self::SCENARIO_SEND],
            [
                ['listId'],
                ExistValidator::class,
                'targetClass' => SubscriberListRecord::class,
                'targetAttribute' => 'id',
                'message' => Craft::t('newsletter-plugin', 'This list was deleted in the meantime. Choose another one.'),
            ],
        ];
    }
}
