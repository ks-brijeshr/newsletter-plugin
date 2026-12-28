<?php

namespace local\newsletterplugin\controllers;

use local\newsletterplugin\Plugin;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Shows the social media icons in emails.
 *
 * It doesn't check the edition, because the icons of emails that were already sent
 * must always work. They also need an address that never changes, and the address of
 * Craft's own resource files changes with every update.
 */
class IconsController extends BaseSiteController
{
    /**
     * The icons in src/web/icons: file name => name for people. The brand icons were made
     * from Simple Icons, which are free to use (CC0).
     */
    public const ICONS = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'linkedin' => 'LinkedIn',
        'tiktok' => 'TikTok',
        'website' => 'Website',
    ];

    /** @throws NotFoundHttpException */
    public function actionShow(string $name): Response
    {
        if (!isset(self::ICONS[$name])) {
            throw new NotFoundHttpException('Icon not found');
        }

        $this->response->setCacheHeaders();

        return $this->response->sendFile(
            Plugin::getInstance()->getBasePath() . "/web/icons/$name.png",
            null,
            ['inline' => true, 'mimeType' => 'image/png'],
        );
    }
}
