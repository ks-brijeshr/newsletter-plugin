<?php

namespace local\newsletterplugin\controllers;

use local\newsletterplugin\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Receives the button on the page behind the link in the confirmation email.
 *
 * It doesn't check the edition, so a link that was already sent always works.
 */
class ConfirmController extends BaseSiteController
{
    /** @throws NotFoundHttpException */
    public function actionIndex(): Response
    {
        $this->requirePostRequest();

        $subscribers = Plugin::getInstance()->getSubscribers();
        $subscriber = $subscribers->getSubscriberByUid($this->getText('subscriberUid'))
            ?? throw new NotFoundHttpException('Subscriber not found');

        $subscribers->confirm($subscriber->id);

        // Back to the same page. It now says that the address is confirmed.
        return $this->redirectToPostedUrl();
    }
}
