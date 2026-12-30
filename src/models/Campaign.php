<?php

namespace local\newsletterplugin\models;

use Craft;
use craft\base\Model;
use craft\validators\StringValidator;
use DateTime;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\Plugin;
use local\newsletterplugin\records\SegmentRecord;
use local\newsletterplugin\records\SubscriberListRecord;
use yii\validators\ExistValidator;

/**
 * One newsletter: what it says and who gets it.
 */
class Campaign extends Model
{
    /** For a test email: the subject and the HTML must be complete. */
    public const SCENARIO_TEST = 'test';

    /** For real: also needs a list or a segment, and the unsubscribe link. */
    public const SCENARIO_SEND = 'send';

    /** Still being written. Nobody got it yet. */
    public const STATUS_DRAFT = 'draft';

    /** The emails are going out in the background. */
    public const STATUS_SENDING = 'sending';

    /** The mail server refused the emails. The people who are left wait until someone continues. */
    public const STATUS_STOPPED = 'stopped';

    public const STATUS_SENT = 'sent';

    /** Every status, with the name shown in the control panel. */
    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_SENDING => 'Sending',
        self::STATUS_STOPPED => 'Stopped',
        self::STATUS_SENT => 'Sent',
    ];

    public ?int $id = null;

    /** The part of an unsubscribe link that says which campaign it is from. */
    public ?string $uid = null;

    /** Only for the control panel. Subscribers see the subject. */
    public ?string $name = null;

    public ?string $subject = null;

    /** The email as HTML. */
    public ?string $body = null;

    /** The list that gets the campaign. null if a segment gets it, or if nothing is chosen yet. */
    public ?int $listId = null;

    /** The segment that gets the campaign, instead of a list. */
    public ?int $segmentId = null;

    /** Read together with the campaign, to show them. Changing them does nothing. */
    public ?string $listName = null;
    public ?string $segmentName = null;

    public string $status = self::STATUS_DRAFT;
    public ?DateTime $dateCreated = null;

    /** When someone clicked "Send now". null for a draft. */
    public ?DateTime $dateStarted = null;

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

    public function isStopped(): bool
    {
        return $this->status === self::STATUS_STOPPED;
    }

    /** Who gets the campaign, as one value for a select field: "list:3", "segment:5", or "" if nothing is chosen. */
    public function getAudience(): string
    {
        return match (true) {
            $this->listId !== null => "list:$this->listId",
            $this->segmentId !== null => "segment:$this->segmentId",
            default => '',
        };
    }

    /** Sets the list or the segment, and removes the other one. */
    public function setAudience(string $audience): void
    {
        preg_match('/^(list|segment):(\d+)$/', $audience, $match);
        [$type, $id] = $match ? [$match[1], (int)$match[2]] : [null, null];

        $this->listId = $type === 'list' ? $id : null;
        $this->segmentId = $type === 'segment' ? $id : null;
    }

    /** The name of the list or the segment. null if nothing is chosen, or it was deleted. */
    public function getAudienceName(): ?string
    {
        return $this->listName ?? $this->segmentName;
    }

    public function attributeLabels(): array
    {
        return [
            'name' => Craft::t('newsletter-plugin', 'Name'),
            'subject' => Craft::t('newsletter-plugin', 'Subject'),
            'body' => Craft::t('newsletter-plugin', 'Content'),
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

    /** A draft can still have its segment from Pro, or the segment can use a list that was deleted. */
    public function validateSegment(string $attribute): void
    {
        $plugin = Plugin::getInstance();

        if (!$plugin->getFeatures()->isEnabled(Feature::SEGMENTS)) {
            $this->addError($attribute, Craft::t('newsletter-plugin', 'Sending to a segment is a Pro feature. Choose a list instead.'));
        } elseif (!$plugin->getSegments()->getSegmentById($this->$attribute)?->validate()) {
            // Otherwise, "isn't on this list" would match every subscriber.
            $this->addError($attribute, Craft::t('newsletter-plugin', 'This segment uses a list or a campaign that was deleted. Edit the segment first.'));
        }
    }

    /** The law requires a way to unsubscribe in every newsletter. */
    public function validateUnsubscribeLink(string $attribute): void
    {
        if (!Plugin::getInstance()->getMergeTags()->hasUnsubscribeTag($this->$attribute)) {
            $this->addError($attribute, Craft::t('newsletter-plugin', 'Add a link with the merge tag {tag}, so people can unsubscribe.', [
                'tag' => '{{ unsubscribe_url }}',
            ]));
        } elseif (!Plugin::getInstance()->getEmails()->hasFullSiteUrl()) {
            $this->addError($attribute, Craft::t('newsletter-plugin', 'The unsubscribe link wouldn’t work, because Craft doesn’t know your website’s address. An admin must enter it as the Base URL under Settings → Sites, such as https://example.com/ and not @web.'));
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
            [
                ['listId'],
                'required',
                'on' => self::SCENARIO_SEND,
                'when' => fn(self $campaign) => $campaign->segmentId === null,
                'message' => Craft::t('newsletter-plugin', 'Choose who gets this campaign.'),
            ],
            [['body'], 'validateUnsubscribeLink', 'on' => self::SCENARIO_SEND],
            [
                ['listId'],
                ExistValidator::class,
                'targetClass' => SubscriberListRecord::class,
                'targetAttribute' => 'id',
                'message' => Craft::t('newsletter-plugin', 'This list was deleted in the meantime. Choose another one.'),
            ],
            [
                ['segmentId'],
                ExistValidator::class,
                'targetClass' => SegmentRecord::class,
                'targetAttribute' => 'id',
                'message' => Craft::t('newsletter-plugin', 'This segment was deleted in the meantime. Choose another one.'),
            ],
            // After the check above, so the segment exists.
            [['segmentId'], 'validateSegment', 'on' => self::SCENARIO_SEND],
        ];
    }
}
