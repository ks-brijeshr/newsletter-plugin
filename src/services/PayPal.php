<?php

namespace local\newsletterplugin\services;

use Craft;
use craft\helpers\App;
use craft\helpers\Json;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use local\newsletterplugin\errors\PaymentException;
use yii\base\Component;

/**
 * Talks to PayPal. Only the Payments service uses it.
 *
 * Paying takes three steps:
 * 1. createOrder() tells PayPal the price and gets the page where the buyer pays.
 * 2. The buyer approves the payment on PayPal's own website.
 * 3. captureOrder() takes the money. Until then, nothing is charged.
 *
 * @see https://developer.paypal.com/docs/api/orders/v2/
 */
class PayPal extends Component
{
    /** The buyer approved the payment, but the money is not taken yet. */
    public const STATUS_APPROVED = 'APPROVED';

    /** The money was taken. */
    public const STATUS_COMPLETED = 'COMPLETED';

    /** PayPal's test system, where all money is fake. Never put the live address here. */
    private const BASE_URL = 'https://api-m.sandbox.paypal.com';

    /** Kept for the rest of the request, so we log in to PayPal only once. */
    private ?Client $client = null;

    /**
     * Creates an order and returns its ID and the PayPal page where the buyer pays.
     *
     * @return array{id: string, approvalUrl: string}
     * @throws PaymentException
     */
    public function createOrder(string $amount, string $currency, string $returnUrl, string $cancelUrl): array
    {
        $order = $this->request('POST', '/v2/checkout/orders', [
            'intent' => 'CAPTURE',
            'purchase_units' => [
                [
                    'description' => 'Newsletter Plugin Pro',
                    'amount' => ['currency_code' => $currency, 'value' => $amount],
                ],
            ],
            'payment_source' => [
                'paypal' => [
                    'experience_context' => [
                        'user_action' => 'PAY_NOW',
                        // Nothing is posted to the buyer, so don't ask for an address.
                        'shipping_preference' => 'NO_SHIPPING',
                        'return_url' => $returnUrl,
                        'cancel_url' => $cancelUrl,
                    ],
                ],
            ],
        ]);

        return [
            'id' => $order['id'],
            'approvalUrl' => array_column($order['links'], 'href', 'rel')['payer-action'],
        ];
    }

    /**
     * The order as PayPal sees it now.
     *
     * @throws PaymentException
     */
    public function getOrder(string $orderId): array
    {
        return $this->request('GET', '/v2/checkout/orders/' . rawurlencode($orderId));
    }

    /**
     * Takes the money for an approved order and returns the updated order.
     *
     * @throws PaymentException
     */
    public function captureOrder(string $orderId): array
    {
        return $this->request('POST', '/v2/checkout/orders/' . rawurlencode($orderId) . '/capture', [], [
            // PayPal answers a repeated ID with the first result. So two requests
            // at the same moment, such as a double refresh, can't charge twice.
            'PayPal-Request-Id' => "capture-$orderId",
            'Prefer' => 'return=representation',
        ]);
    }

    /** @throws PaymentException */
    private function request(string $method, string $path, array $body = [], array $headers = []): array
    {
        $options = ['headers' => $headers];

        if ($method === 'POST') {
            // PayPal expects a JSON object. An empty PHP array would become a list: [].
            $options['json'] = (object)$body;
        }

        try {
            $response = $this->getClient()->request($method, $path, $options);
        } catch (GuzzleException $e) {
            Craft::error("PayPal request failed: {$e->getMessage()}", __METHOD__);

            throw new PaymentException(Craft::t('newsletter-plugin', 'PayPal couldn’t process the payment. Please try again.'), 0, $e);
        }

        return Json::decode((string)$response->getBody());
    }

    /**
     * An HTTP client that is logged in to PayPal.
     *
     * @throws GuzzleException
     * @throws PaymentException
     */
    private function getClient(): Client
    {
        return $this->client ??= Craft::createGuzzleClient([
            'base_uri' => self::BASE_URL,
            'timeout' => 30,
            'headers' => ['Authorization' => 'Bearer ' . $this->fetchAccessToken()],
        ]);
    }

    /**
     * Exchanges the client ID and secret for a short-lived access token.
     *
     * @throws GuzzleException
     * @throws PaymentException
     */
    private function fetchAccessToken(): string
    {
        // Keys are read from .env, so they never end up in the code or in git.
        $clientId = App::env('NEWSLETTER_PAYPAL_CLIENT_ID');
        $secret = App::env('NEWSLETTER_PAYPAL_SECRET');

        if (!$clientId || !$secret) {
            throw new PaymentException(Craft::t('newsletter-plugin', 'PayPal isn’t set up. Add NEWSLETTER_PAYPAL_CLIENT_ID and NEWSLETTER_PAYPAL_SECRET to the .env file.'));
        }

        $response = Craft::createGuzzleClient(['timeout' => 30])->request('POST', self::BASE_URL . '/v1/oauth2/token', [
            'auth' => [$clientId, $secret],
            'form_params' => ['grant_type' => 'client_credentials'],
        ]);

        return Json::decode((string)$response->getBody())['access_token'];
    }
}
