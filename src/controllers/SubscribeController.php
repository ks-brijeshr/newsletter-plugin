<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\web\Controller;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\models\Subscriber;
use local\newsletterplugin\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Receives the subscribe form on the website.
 *
 * Everyone on the internet can call this, so it never tells whether an email
 * is already a subscriber.
 */
class SubscribeController extends Controller
{
    /** The field that people can't see. See _subscribe-form.twig. */
    private const TRAP_FIELD = 'website';

    /** Visitors don't log in. */
    protected array|bool|int $allowAnonymous = self::ALLOW_ANONYMOUS_LIVE;

    /** @throws NotFoundHttpException */
    public function actionIndex(): ?Response
    {
        $this->requirePostRequest();

        $plugin = Plugin::getInstance();
        $list = $plugin->getLists()->getListByUid($this->getText('listUid'));

        // Not requireEnabled(), because its message about upgrading isn't meant for visitors.
        if ($list === null || !$plugin->getFeatures()->isEnabled(Feature::FORMS)) {
            throw new NotFoundHttpException('Form not found');
        }

        // Bots fill in every field. They get the normal answer, so they don't learn what gave them away.
        $isBot = $this->getText(self::TRAP_FIELD) !== '';

        $subscriber = new Subscriber([
            'email' => $this->getText('email'),
            'firstName' => $this->getText('firstName'),
            'lastName' => $this->getText('lastName'),
        ]);

        if (!$isBot && !$plugin->getSubscribers()->subscribe($subscriber, $list->id)) {
            // Craft shows the page again, with this subscriber as a variable.
            return $this->asModelFailure($subscriber, modelName: 'newsletterSubscriber');
        }

        Craft::$app->getSession()->setFlash('newsletter-plugin-subscribed', $list->uid);

        return $this->redirectToPostedUrl();
    }

    /** A posted value. Anything that isn't text, such as email[]=x, counts as empty. */
    private function getText(string $name): string
    {
        $value = $this->request->getBodyParam($name);

        return is_string($value) ? $value : '';
    }
}
