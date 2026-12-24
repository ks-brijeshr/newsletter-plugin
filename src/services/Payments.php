<?php

namespace local\newsletterplugin\services;

use Craft;
use craft\db\Query;
use local\newsletterplugin\db\Table;
use local\newsletterplugin\editions\ProPlan;
use local\newsletterplugin\errors\PaymentException;
use local\newsletterplugin\Plugin;
use local\newsletterplugin\records\PaymentRecord;
use yii\base\Component;

/**
 * Sells the Pro edition: starts a payment, checks it and unlocks Pro.
 *
 * Practice only. A plugin in Craft's Plugin Store doesn't need this service,
 * because the store takes the payment.
 */
class Payments extends Component
{
    private ?bool $hasCompletedPayment = null;

    /** Whether Pro was paid for on this site. */
    public function hasCompletedPayment(): bool
    {
        // Kept for the rest of the request, because one page asks this many times.
        return $this->hasCompletedPayment ??= (new Query())
            ->from(Table::PAYMENTS)
            ->where(['status' => PaymentRecord::STATUS_COMPLETED])
            ->exists();
    }

    /**
     * Creates a PayPal order for Pro.
     *
     * @return string The PayPal page to send the buyer to
     * @throws PaymentException
     */
    public function startPayment(string $returnUrl, string $cancelUrl): string
    {
        $order = Plugin::getInstance()->getPayPal()->createOrder(ProPlan::PRICE, ProPlan::CURRENCY, $returnUrl, $cancelUrl);

        // Saved before the buyer pays, so completePayment() knows which
        // orders belong to this site and what they must cost.
        $payment = new PaymentRecord();
        $payment->orderId = $order['id'];
        $payment->status = PaymentRecord::STATUS_PENDING;
        $payment->amount = ProPlan::PRICE;
        $payment->currency = ProPlan::CURRENCY;
        $payment->save(false);

        return $order['approvalUrl'];
    }

    /**
     * Checks with PayPal that the order was paid, then unlocks Pro.
     *
     * Coming back from PayPal proves nothing, because anyone can type that URL.
     * Only PayPal's own answer counts. Safe to run again for the same order,
     * for example when the buyer refreshes the page.
     *
     * @throws PaymentException if the order isn't paid
     */
    public function completePayment(string $orderId): void
    {
        $payment = PaymentRecord::findOne(['orderId' => $orderId]);

        if ($payment === null) {
            throw new PaymentException(Craft::t('newsletter-plugin', 'This payment wasn’t started on this site.'));
        }

        if ($payment->status !== PaymentRecord::STATUS_COMPLETED) {
            $payment->captureId = $this->capturePayment($payment);
            $payment->status = PaymentRecord::STATUS_COMPLETED;
            $payment->save(false);
        }

        $this->hasCompletedPayment = true;
        Craft::$app->getPlugins()->switchEdition('newsletter-plugin', Plugin::EDITION_PRO);
    }

    /**
     * Takes the money if that hasn't happened yet, and checks the result.
     *
     * @return string PayPal's ID for the money received
     * @throws PaymentException
     */
    private function capturePayment(PaymentRecord $payment): string
    {
        $payPal = Plugin::getInstance()->getPayPal();
        $order = $payPal->getOrder($payment->orderId);

        // The money may already be taken, if an earlier request stopped halfway.
        if ($order['status'] === PayPal::STATUS_APPROVED) {
            $order = $payPal->captureOrder($payment->orderId);
        }

        $capture = $order['purchase_units'][0]['payments']['captures'][0] ?? null;

        // The capture has its own status. It can still be pending, or be
        // declined, on an order that is completed.
        if ($capture === null || $capture['status'] !== PayPal::STATUS_COMPLETED) {
            throw new PaymentException(Craft::t('newsletter-plugin', 'PayPal hasn’t confirmed the payment, so Pro is still locked.'));
        }

        // Compared with what we asked for, not with ProPlan, whose price
        // can change while the buyer is on PayPal's page.
        if ($capture['amount']['value'] !== $payment->amount || $capture['amount']['currency_code'] !== $payment->currency) {
            Craft::error("Wrong amount paid for PayPal order $payment->orderId.", __METHOD__);

            throw new PaymentException(Craft::t('newsletter-plugin', 'The amount paid doesn’t match the price of Pro.'));
        }

        return $capture['id'];
    }
}
