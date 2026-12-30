<?php

namespace local\newsletterplugin\services;

use craft\helpers\Html;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\Plugin;
use yii\base\Component;

/**
 * Replaces merge tags in a campaign with the details of one subscriber.
 *
 * {{ first_name }}             the first name, or nothing if we don't know it
 * {{ first_name or "there" }}  the first name, or "there"
 *
 * It looks like Twig but isn't. Twig could run code from a campaign, and one typo
 * would stop the whole email. Here, only the tags in getValues() do something.
 */
class MergeTags extends Component
{
    /**
     * Replaces the tags in the HTML of an email.
     *
     * @param string|null $campaignUid Only for an email that is really sent, not for a preview or a test
     */
    public function replaceInHtml(string $html, Subscriber $subscriber, ?string $campaignUid = null): string
    {
        // Anyone can type HTML as their name into the subscribe form.
        $values = array_map(fn(string $value) => Html::encode($value), $this->getValues($subscriber, $campaignUid));

        return $this->replace($html, $values);
    }

    /** Like replaceInHtml(), but for plain text, such as the subject. */
    public function replaceInText(string $text, Subscriber $subscriber, ?string $campaignUid = null): string
    {
        return $this->replace($text, $this->getValues($subscriber, $campaignUid));
    }

    /**
     * Tags with a mistake, such as "{{ frist_name }}". People would get them as they are typed.
     *
     * @return string[]
     */
    public function findInvalidTags(string $text): array
    {
        // Every correct tag is replaced, so what is left isn't correct.
        $rest = $this->replaceInText($text, new Subscriber());
        preg_match_all('/{{[^{}<>\r\n]*}{0,2}/', $rest, $matches);

        return array_values(array_unique($matches[0]));
    }

    public function hasUnsubscribeTag(string $html): bool
    {
        return preg_match('/{{\s*unsubscribe_url\b/', $html) === 1;
    }

    /**
     * The value of every tag that this edition can use.
     *
     * @return array<string, string>
     */
    private function getValues(Subscriber $subscriber, ?string $campaignUid): array
    {
        // Works in every edition, because unsubscribing must never be locked. See Feature.
        $values = ['unsubscribe_url' => $subscriber->getUnsubscribeUrl($campaignUid)];

        if (Plugin::getInstance()->getFeatures()->isEnabled(Feature::MERGE_TAGS)) {
            $values['first_name'] = $subscriber->firstName ?? '';
            $values['last_name'] = $subscriber->lastName ?? '';
            $values['email'] = $subscriber->email ?? '';
        }

        return $values;
    }

    /** @param array<string, string> $values */
    private function replace(string $text, array $values): string
    {
        // A tag name, and maybe: or "fallback". Single quotes and &quot; work too, for a tag inside an HTML attribute.
        $pattern = '/{{\s*(\w+)(?:\s+or\s+(["\']|&quot;)(.*?)\2)?\s*}}/s';

        return preg_replace_callback($pattern, function(array $match) use ($values) {
            [$tag, $name] = $match;
            $fallback = $match[3] ?? '';

            // An unknown tag stays as it is, so the preview shows the mistake.
            $value = $values[$name] ?? $tag;

            return $value === '' ? $fallback : $value;
        }, $text);
    }
}
