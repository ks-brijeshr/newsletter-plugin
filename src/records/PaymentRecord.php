<?php

namespace local\newsletterplugin\records;

use craft\db\ActiveRecord;
use local\newsletterplugin\db\Table;

/**
 * One row of the payments table. Only the Payments service uses it.
 *
 * @property int $id
 * @property string $orderId PayPal's ID for the order
 * @property string|null $captureId PayPal's ID for the money received. Needed to find or refund the payment in PayPal
 * @property string $status
 * @property string $amount
 * @property string $currency
 */
class PaymentRecord extends ActiveRecord
{
    /** The buyer was sent to PayPal. Stays like this if they never pay. */
    public const STATUS_PENDING = 'pending';

    /** PayPal confirmed that the money was received. Only this status unlocks Pro. */
    public const STATUS_COMPLETED = 'completed';

    public static function tableName(): string
    {
        return Table::PAYMENTS;
    }
}
