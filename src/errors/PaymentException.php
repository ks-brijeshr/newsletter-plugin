<?php

namespace local\newsletterplugin\errors;

use yii\base\Exception;

/**
 * A payment could not be started or finished.
 *
 * Its message is shown to the person who pays, so write it for them. Technical
 * details belong in the log.
 */
class PaymentException extends Exception
{
}
