<?php

namespace local\newsletterplugin\services;

use Craft;
use craft\elements\Asset;
use craft\helpers\Assets;
use craft\models\Volume;
use craft\web\UploadedFile;
use local\newsletterplugin\Plugin;
use yii\base\Component;

/**
 * Saves the images that people upload in the drag & drop editor.
 */
class Images extends Component
{
    /**
     * The volumes that an email can use. Images in the others have no address, so
     * nobody could see them in an email.
     *
     * @return Volume[]
     */
    public function getPublicVolumes(): array
    {
        return array_values(array_filter(
            Craft::$app->getVolumes()->getAllVolumes(),
            fn(Volume $volume) => $volume->getFs()->hasUrls,
        ));
    }

    /**
     * Where the logged-in user can upload images to. null if no volume is chosen
     * in the settings, or if they aren't allowed to upload to it.
     */
    public function getUploadVolume(): ?Volume
    {
        $uid = Plugin::getInstance()->getSettings()->imageVolumeUid;

        foreach ($this->getPublicVolumes() as $volume) {
            if ($volume->uid === $uid && Craft::$app->getUser()->checkPermission("saveAssets:$volume->uid")) {
                return $volume;
            }
        }

        return null;
    }

    /**
     * Saves an uploaded image as an asset.
     *
     * @return Asset With errors in $asset->getErrors() if it couldn't be saved
     */
    public function saveImage(UploadedFile $file, Volume $volume): Asset
    {
        $asset = new Asset();
        $asset->tempFilePath = $file->saveAsTempFile();
        $asset->setFilename(Assets::prepareAssetName($file->name));
        $asset->newFolderId = Craft::$app->getAssets()->getRootFolderByVolumeId($volume->id)->id;
        $asset->setVolumeId($volume->id);
        $asset->uploaderId = Craft::$app->getUser()->getId();
        // A second "logo.png" gets another name, so it can't change an email that was already sent.
        $asset->avoidFilenameConflicts = true;
        $asset->setScenario(Asset::SCENARIO_CREATE);

        Craft::$app->getElements()->saveElement($asset);

        return $asset;
    }
}
