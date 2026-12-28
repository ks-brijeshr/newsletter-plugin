<?php

namespace local\newsletterplugin\models;

use craft\base\Model;

/**
 * The plugin's settings. Craft saves them in the project config.
 */
class Settings extends Model
{
    /** UID of the asset volume for images that people upload in the drag & drop editor. */
    public ?string $imageVolumeUid = null;

    protected function defineRules(): array
    {
        return [
            // The setting's "None" option sends an empty text.
            ['imageVolumeUid', 'default'],
        ];
    }
}
