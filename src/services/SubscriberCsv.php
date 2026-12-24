<?php

namespace local\newsletterplugin\services;

use Craft;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\Plugin;
use yii\base\Component;

/**
 * Turns subscribers into the rows of a CSV file. Craft itself writes the file.
 */
class SubscriberCsv extends Component
{
    /**
     * The first row of the file, in the same order as the values in getRows().
     *
     * @return string[]
     */
    public function getHeadings(): array
    {
        return [
            Craft::t('newsletter-plugin', 'Email'),
            Craft::t('newsletter-plugin', 'First name'),
            Craft::t('newsletter-plugin', 'Last name'),
            Craft::t('newsletter-plugin', 'Phone'),
            Craft::t('newsletter-plugin', 'Status'),
            Craft::t('newsletter-plugin', 'Lists'),
            Craft::t('newsletter-plugin', 'Added'),
        ];
    }

    /**
     * One row for every subscriber, newest first.
     *
     * @return array<int, string[]>
     */
    public function getRows(): array
    {
        $plugin = Plugin::getInstance();
        $listNames = $plugin->getLists()->getListNamesBySubscriber();

        return array_map(fn(Subscriber $subscriber) => [
            $subscriber->email,
            // Craft would write null as the word "null".
            $subscriber->firstName ?? '',
            $subscriber->lastName ?? '',
            $subscriber->phone ?? '',
            // The saved value, not its translated name, so it is the same in every language.
            $subscriber->status,
            implode(', ', $listNames[$subscriber->id] ?? []),
            $subscriber->dateCreated->format('Y-m-d'),
        ], $plugin->getSubscribers()->getSubscribers());
    }
}
