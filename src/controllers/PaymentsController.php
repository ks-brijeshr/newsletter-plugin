<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\UrlHelper;
use local\newsletterplugin\errors\PaymentException;
use local\newsletterplugin\Plugin;
use yii\web\Response;

/**
 * Upgrading to Pro: sends the buyer to PayPal and handles their return.
 */
class PaymentsController extends BaseCpController
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Also checks that the site allows admin changes. Without them Craft can't
        // switch the edition, and the buyer would pay for nothing.
        $this->requireAdmin();

        return true;
    }

    /** The "Pay with PayPal" button. */
    public function actionStart(): Response
    {
        $this->requirePostRequest();

        $plugin = Plugin::getInstance();

        // An old browser tab can still show the button after someone has paid.
        if (!$plugin->getFeatures()->canUpgrade()) {
            return $this->redirect(UrlHelper::cpUrl('newsletter-plugin'));
        }

        try {
            $payPalUrl = $plugin->getPayments()->startPayment(
                UrlHelper::cpUrl('newsletter-plugin/payments/complete'),
                UrlHelper::cpUrl('newsletter-plugin/payments/cancel'),
            );
        } catch (PaymentException $e) {
            return $this->redirectWithError($e);
        }

        return $this->redirect($payPalUrl);
    }

    /** PayPal sends the buyer here after they approve the payment. */
    public function actionComplete(): Response
    {
        // PayPal adds the order ID to the URL and calls it "token".
        $orderId = (string)$this->request->getRequiredQueryParam('token');

        try {
            Plugin::getInstance()->getPayments()->completePayment($orderId);
        } catch (PaymentException $e) {
            return $this->redirectWithError($e);
        }

        $this->setSuccessFlash(Craft::t('newsletter-plugin', 'Payment received. Welcome to Pro!'));

        return $this->redirect(UrlHelper::cpUrl('newsletter-plugin'));
    }

    /** PayPal sends the buyer here if they cancel. */
    public function actionCancel(): Response
    {
        Craft::$app->getSession()->setNotice(Craft::t('newsletter-plugin', 'Payment cancelled. Nothing was charged.'));

        return $this->redirect(UrlHelper::cpUrl('newsletter-plugin'));
    }

    private function redirectWithError(PaymentException $e): Response
    {
        $this->setFailFlash($e->getMessage());

        return $this->redirect(UrlHelper::cpUrl('newsletter-plugin'));
    }
}
