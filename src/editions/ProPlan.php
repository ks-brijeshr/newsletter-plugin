<?php

namespace local\newsletterplugin\editions;

/**
 * What Pro costs. The upgrade popup shows this price.
 *
 * The price lives in PHP on purpose. A price sent by the browser can be
 * changed by the user, so the payment must always read it from here.
 */
final class ProPlan
{
    /** One-time price. A string, because decimals like 99.10 are not exact as floats. */
    public const PRICE = '99.00';

    /** Three-letter currency code. PayPal does not support INR for these payments. */
    public const CURRENCY = 'USD';
}
