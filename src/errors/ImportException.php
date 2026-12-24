<?php

namespace local\newsletterplugin\errors;

use yii\base\Exception;

/**
 * A CSV file can't be imported at all, so nothing from it was saved.
 *
 * Its message is shown to the person who uploads the file. Tell them what to change.
 */
class ImportException extends Exception
{
}
