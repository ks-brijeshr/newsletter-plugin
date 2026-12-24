<?php

namespace local\newsletterplugin\console\controllers;

use craft\console\Controller;
use craft\helpers\Console;
use local\newsletterplugin\Plugin;
use yii\base\InvalidArgumentException;
use yii\console\ExitCode;

/**
 * Manages subscribers from the terminal.
 */
class SubscribersController extends Controller
{
    /**
     * Puts someone on a list, and creates the subscriber if the email is new.
     *
     * @param string $email
     * @param string $listName The name of an existing list
     */
    public function actionAddToList(string $email, string $listName): int
    {
        try {
            Plugin::getInstance()->getSubscribers()->addToList($email, $listName);
        } catch (InvalidArgumentException $e) {
            $this->stderr($e->getMessage() . PHP_EOL, Console::FG_RED);
            return ExitCode::DATAERR;
        }

        $this->stdout("“{$email}” is on the list “{$listName}”." . PHP_EOL, Console::FG_GREEN);
        return ExitCode::OK;
    }
}
