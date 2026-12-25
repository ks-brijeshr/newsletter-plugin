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
    /** Checks everything an email needs. Without it, only what a draft needs is checked. */
    public const SCENARIO_SEND = 'send';

    /** Still being written. Nobody got it yet. */
    public const STATUS_DRAFT = 'draft';

    /** Every status, with the name shown in the control panel. */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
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

    public function attributeLabels(): array
    {
        return [
            'name' => Craft::t('newsletter-plugin', 'Name'),
            'subject' => Craft::t('newsletter-plugin', 'Subject'),
            'body' => Craft::t('newsletter-plugin', 'HTML'),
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
            [['subject', 'body'], 'required', 'on' => self::SCENARIO_SEND],
            [['subject', 'body'], 'validateMergeTags', 'on' => self::SCENARIO_SEND],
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
