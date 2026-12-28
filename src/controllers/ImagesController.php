<?php

namespace local\newsletterplugin\controllers;

use craft\web\UploadedFile;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\Plugin;
use yii\validators\ImageValidator;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Receives the images that people upload in the drag & drop editor.
 */
class ImagesController extends BaseCpController
{
    /** @throws ForbiddenHttpException */
    public function actionUpload(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $plugin = Plugin::getInstance();
        $plugin->getFeatures()->requireEnabled(Feature::EMAIL_EDITOR);

        $volume = $plugin->getImages()->getUploadVolume()
            ?? throw new ForbiddenHttpException('User is not permitted to upload images');

        $file = UploadedFile::getInstanceByName('image');
        // The other kinds, such as SVG and WebP, don't work in many mail programs.
        $validator = new ImageValidator(['extensions' => ['gif', 'jpeg', 'jpg', 'png']]);

        if (!$validator->validate($file, $error)) {
            return $this->asFailure($error);
        }

        $asset = $plugin->getImages()->saveImage($file, $volume);

        if ($asset->hasErrors()) {
            return $this->asFailure(implode(' ', $asset->getErrorSummary(true)));
        }

        return $this->asJson(['url' => $asset->getUrl()]);
    }
}
