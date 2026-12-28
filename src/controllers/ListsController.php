<?php

namespace local\newsletterplugin\controllers;

use Craft;
use craft\helpers\UrlHelper;
use craft\i18n\Locale;
use local\newsletterplugin\editions\Feature;
use local\newsletterplugin\editions\Limit;
use local\newsletterplugin\models\SubscriberList;
use local\newsletterplugin\Plugin;
use yii\web\ForbiddenHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

/**
 * Control panel pages for lists: overview, add, edit and delete.
 *
 * The edition's limit blocks only adding. Lists above the limit, left over
 * from Pro, can still be edited and deleted.
 */
class ListsController extends BaseCpController
{
    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        // Checked here once, so it covers every action below.
        Plugin::getInstance()->getFeatures()->requireEnabled(Feature::LISTS);

        return true;
    }

    public function actionIndex(): Response
    {
        $plugin = Plugin::getInstance();
        $canAddList = $plugin->getFeatures()->canAddMore(Limit::LISTS, $plugin->getLists()->getTotalLists());

        return $this->renderTemplate('newsletter-plugin/lists/_index', [
            'limitMessage' => $canAddList ? null : $plugin->getFeatures()->getLimitMessage(Limit::LISTS),
        ]);
    }

    /** Sends one page of rows to the table on the list page. */
    public function actionTableData(): Response
    {
        $service = Plugin::getInstance()->getLists();
        // A campaign's list menu shows these same numbers.
        $subscribedCounts = $service->getSubscribedCounts();

        return $this->asTableData($service->getTotalLists(), fn(int $offset, int $limit) => array_map(
            fn(SubscriberList $list) => $this->createTableRow($list, $subscribedCounts[$list->id] ?? 0),
            $service->getLists($offset, $limit),
        ));
    }

    /**
     * The add and edit page.
     *
     * @param SubscriberList|null $list Set by Craft when saving failed, so the
     * form shows what the user typed together with the errors
     * @throws ForbiddenHttpException
     * @throws NotFoundHttpException
     */
    public function actionEdit(?int $listId = null, ?SubscriberList $list = null): Response
    {
        $list ??= $listId ? $this->findList($listId) : $this->newList();

        $features = Plugin::getInstance()->getFeatures();

        return $this->renderTemplate('newsletter-plugin/lists/_edit', [
            'list' => $list,
            'hasForm' => $list->id !== null && $features->isEnabled(Feature::FORMS),
            'canTurnOnDoubleOptIn' => $features->isEnabled(Feature::DOUBLE_OPT_IN),
        ]);
    }

    /** @throws ForbiddenHttpException if the edition doesn't include double opt-in */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $plugin = Plugin::getInstance();
        $listId = $this->request->getBodyParam('listId');
        $list = $listId ? $this->findList((int)$listId) : $this->newList();
        $list->name = $this->request->getBodyParam('name');

        // Without the switch in the form, the list keeps its setting.
        $doubleOptIn = (bool)$this->request->getBodyParam('doubleOptIn', $list->doubleOptIn);

        // Only turning it on is blocked. A list that already uses it keeps asking people to confirm.
        if ($doubleOptIn && !$list->doubleOptIn) {
            $plugin->getFeatures()->requireEnabled(Feature::DOUBLE_OPT_IN);
        }

        $list->doubleOptIn = $doubleOptIn;

        if (!$plugin->getLists()->saveList($list)) {
            return $this->asModelFailure(
                $list,
                Craft::t('newsletter-plugin', 'Couldn’t save list.'),
                'list',
            );
        }

        return $this->asModelSuccess(
            $list,
            Craft::t('newsletter-plugin', 'List saved.'),
            'list',
        );
    }

    public function actionDelete(): ?Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $id = (int)$this->request->getRequiredBodyParam('id');

        if (!Plugin::getInstance()->getLists()->deleteListById($id)) {
            return $this->asFailure(Craft::t('newsletter-plugin', 'Couldn’t delete list.'));
        }

        return $this->asSuccess();
    }

    /** @throws NotFoundHttpException */
    private function findList(int $id): SubscriberList
    {
        return Plugin::getInstance()->getLists()->getListById($id)
            ?? throw new NotFoundHttpException('List not found');
    }

    /**
     * An empty list to fill in, if the edition allows one more.
     *
     * @throws ForbiddenHttpException if the limit is reached
     */
    private function newList(): SubscriberList
    {
        $plugin = Plugin::getInstance();
        $plugin->getFeatures()->requireCanAddMore(Limit::LISTS, $plugin->getLists()->getTotalLists());

        return new SubscriberList();
    }

    /** Craft's table escapes "title" itself, and the other columns hold no text typed by a user. */
    private function createTableRow(SubscriberList $list, int $subscribedCount): array
    {
        $formatter = Craft::$app->getFormatter();

        return [
            'id' => $list->id,
            'title' => $list->name,
            'url' => UrlHelper::cpUrl("newsletter-plugin/lists/$list->id"),
            'subscribedCount' => $formatter->asInteger($subscribedCount),
            'subscriberCount' => $formatter->asInteger($list->subscriberCount),
            'dateAdded' => $formatter->asDate($list->dateCreated, Locale::LENGTH_SHORT),
        ];
    }
}
