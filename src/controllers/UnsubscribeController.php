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

        $subscribers = Plugin::getInstance()->getSubscribers();
        $subscriber = $subscribers->getSubscriberByUid($this->getText('subscriberUid'))
            ?? throw new NotFoundHttpException('Subscriber not found');

        $subscribers->unsubscribe($subscriber->id);

        // Back to the same page. It now says that the person is unsubscribed.
        return $this->redirectToPostedUrl();
    }
}
