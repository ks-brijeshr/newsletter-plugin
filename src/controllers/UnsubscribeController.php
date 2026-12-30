<?php

namespace local\newsletterplugin\controllers;

use local\newsletterplugin\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Receives the button on the unsubscribe page.
 *
 * It doesn't check the edition, because unsubscribing must always work. See Feature.
 */
class UnsubscribeController extends BaseSiteController
{
    /** @throws NotFoundHttpException */
    public function actionIndex(): Response
    {
        $this->requirePostRequest();

        $plugin = Plugin::getInstance();
        $subscriber = $plugin->getSubscribers()->getSubscriberByUid($this->getText('subscriberUid'))
            ?? throw new NotFoundHttpException('Subscriber not found');

        $plugin->getSubscribers()->unsubscribe($subscriber->id);
        // Empty if the link isn't from a campaign, such as the one on the subscriber's page.
        $plugin->getReports()->addUnsubscribe($subscriber->id, $this->getText('campaignUid'));

        // Back to the same page. It now says that the person is unsubscribed.
        return $this->redirectToPostedUrl();
    }
}
