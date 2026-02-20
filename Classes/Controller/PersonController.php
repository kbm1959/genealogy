<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;


use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Service\ListAggregationService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * PersonController
 */
class PersonController extends ActionController
{
    private const DEFAULT_ITEMS_PER_PAGE = 25;

    public function __construct(
        protected readonly PersonRepository $personRepository,
        protected readonly ListAggregationService $listAggregationService
    ) {
    }

    /**
     * action list
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function listAction(): ResponseInterface
    {
        $displayMode = $this->resolveDisplayMode();
        $topicUid = $this->resolveIntArgument('topicUid');
        $search = $this->resolveStringArgument('search');
        $page = max(1, $this->resolveIntArgument('page', 1));
        $offset = ($page - 1) * self::DEFAULT_ITEMS_PER_PAGE;
        $storagePageIds = $this->resolveStoragePageIds();
        $destinationPage = (int)$this->resolveSettingValue('destinationPage', 0);
        $familyDetailPage = (int)$this->resolveSettingValue('familyDetailPage', 0);
        $listPageUid = $this->resolveCurrentPageUid();
        if ($familyDetailPage <= 0) {
            $familyDetailPage = $destinationPage;
        }

        $totalCount = $this->personRepository->countPersonsForListMode($displayMode, $topicUid, $search, $storagePageIds);
        if ($totalCount === 0 && is_array($storagePageIds)) {
            $storagePageIds = null;
            $totalCount = $this->personRepository->countPersonsForListMode($displayMode, $topicUid, $search, $storagePageIds);
        }

        if ($search !== '' && $totalCount === 1) {
            $personUids = $this->personRepository->findPersonUidsForListMode($displayMode, $topicUid, $search, 1, 0, $storagePageIds);
            $personUid = $personUids[0] ?? 0;
            if ($personUid > 0) {
                $uriBuilder = $this->uriBuilder->reset();
                if ($familyDetailPage > 0) {
                    $uriBuilder->setTargetPageUid($familyDetailPage);
                }

                $uri = $uriBuilder->uriFor(
                    'show',
                    ['person' => $personUid],
                    'Person',
                    'Genealogy',
                    'FamilyDetail'
                );

                return $this->redirectToUri($uri, 303);
            }
        }

        $personUids = $this->personRepository->findPersonUidsForListMode(
            $displayMode,
            $topicUid,
            $search,
            self::DEFAULT_ITEMS_PER_PAGE,
            $offset,
            $storagePageIds
        );
        $people = $this->personRepository->findByUidListInOrder($personUids);

        $topicAggregates = $this->listAggregationService->getTopicAggregates($displayMode, $storagePageIds);
        $selectedTopic = null;
        foreach ($topicAggregates as $topicAggregate) {
            if ((int)$topicAggregate['topicUid'] === $topicUid) {
                $selectedTopic = $topicAggregate;
                break;
            }
        }

        $totalPages = max(1, (int)ceil($totalCount / self::DEFAULT_ITEMS_PER_PAGE));
        $showSearchBox = $totalCount > $this->resolveSearchBoxMinItemsToDisplay();

        $this->view->assignMultiple([
            'people' => $people,
            'displayMode' => $displayMode,
            'topicUid' => $topicUid,
            'destinationPage' => $destinationPage,
            'familyDetailPage' => $familyDetailPage,
            'listPageUid' => $listPageUid,
            'selectedTopic' => $selectedTopic,
            'search' => $search,
            'showSearchBox' => $showSearchBox,
            'totalCount' => $totalCount,
            'pager' => [
                'currentPage' => $page,
                'totalPages' => $totalPages,
                'hasPrevious' => $page > 1,
                'hasNext' => $page < $totalPages,
                'itemsPerPage' => self::DEFAULT_ITEMS_PER_PAGE,
                'previousPage' => max(1, $page - 1),
                'nextPage' => min($totalPages, $page + 1),
            ],
        ]);

        return $this->htmlResponse();
    }

    /**
     * action show
     *
     * @param \KBM\Genealogy\Domain\Model\Person $person
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function showAction(\KBM\Genealogy\Domain\Model\Person $person): ResponseInterface
    {
        $destinationPage = (int)$this->resolveSettingValue('destinationPage', 0);
        $familyDetailPage = (int)$this->resolveSettingValue('familyDetailPage', 0);
        if ($familyDetailPage <= 0) {
            $familyDetailPage = $destinationPage;
        }

        $backPageUid = $this->resolveIntArgument('returnPageUid', 0);
        if ($backPageUid <= 0) {
            $backPageUid = $destinationPage;
        }

        $backArguments = [
            'displayMode' => $this->resolveStringArgument('returnDisplayMode') ?: $this->resolveDisplayMode(),
            'topicUid' => $this->resolveIntArgument('returnTopicUid', 0),
            'search' => $this->resolveStringArgument('returnSearch'),
            'page' => max(1, $this->resolveIntArgument('returnListPage', 1)),
        ];

        $this->view->assignMultiple([
            'person' => $person,
            'destinationPage' => $destinationPage,
            'familyDetailPage' => $familyDetailPage,
            'backPageUid' => $backPageUid,
            'backArguments' => $backArguments,
        ]);
        return $this->htmlResponse();
    }

    /**
     * action new
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function newAction(): ResponseInterface
    {
        return $this->htmlResponse();
    }

    /**
     * action create
     *
     * @param \KBM\Genealogy\Domain\Model\Person $newPerson
     */
    public function createAction(\KBM\Genealogy\Domain\Model\Person $newPerson)
    {
        $this->addFlashMessage('The object was created. Please be aware that this action is publicly accessible unless you implement an access check. See https://docs.typo3.org/p/friendsoftypo3/extension-builder/master/en-us/User/Index.html', '', ContextualFeedbackSeverity::WARNING);
        $this->personRepository->add($newPerson);
        $this->redirect('list');
    }

    /**
     * action edit
     *
     * @param \KBM\Genealogy\Domain\Model\Person $person
     * @TYPO3\CMS\Extbase\Annotation\IgnoreValidation("person")
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function editAction(\KBM\Genealogy\Domain\Model\Person $person): \Psr\Http\Message\ResponseInterface
    {
        $this->view->assign('person', $person);
        return $this->htmlResponse();
    }

    /**
     * action update
     *
     * @param \KBM\Genealogy\Domain\Model\Person $person
     */
    public function updateAction(\KBM\Genealogy\Domain\Model\Person $person)
    {
        $this->addFlashMessage('The object was updated. Please be aware that this action is publicly accessible unless you implement an access check. See https://docs.typo3.org/p/friendsoftypo3/extension-builder/master/en-us/User/Index.html', '', ContextualFeedbackSeverity::WARNING);
        $this->personRepository->update($person);
        $this->redirect('list');
    }

    /**
     * action delete
     *
     * @param \KBM\Genealogy\Domain\Model\Person $person
     */
    public function deleteAction(\KBM\Genealogy\Domain\Model\Person $person)
    {
        $this->addFlashMessage('The object was deleted. Please be aware that this action is publicly accessible unless you implement an access check. See https://docs.typo3.org/p/friendsoftypo3/extension-builder/master/en-us/User/Index.html', '', ContextualFeedbackSeverity::WARNING);
        $this->personRepository->remove($person);
        $this->redirect('list');
    }

    /**
     * Resolves display mode from settings with safe fallback.
     */
    private function resolveDisplayMode(): string
    {
        $displayMode = $this->request->hasArgument('displayMode')
            ? trim((string)$this->request->getArgument('displayMode'))
            : trim((string)$this->resolveSettingValue('displayMode', 'surnames'));
        if (!$this->listAggregationService->isSupportedMode($displayMode)) {
            return 'surnames';
        }

        return $displayMode;
    }

    /**
     * Resolves integer request arguments.
     *
     * @param string $name
     * @param int $default
     */
    private function resolveIntArgument(string $name, int $default = 0): int
    {
        if (!$this->request->hasArgument($name)) {
            return $default;
        }

        return (int)$this->request->getArgument($name);
    }

    /**
     * Resolves string request arguments.
     *
     * @param string $name
     */
    private function resolveStringArgument(string $name): string
    {
        if (!$this->request->hasArgument($name)) {
            return '';
        }

        return trim((string)$this->request->getArgument($name));
    }

    /**
     * Resolves storage page ids from FlexForm settings.
     *
     * @return array<int, int>|null
     */
    private function resolveStoragePageIds(): ?array
    {
        $rawStoragePid = $this->resolveSettingValue('storagePid');
        if ($rawStoragePid === null) {
            return null;
        }

        if (is_array($rawStoragePid)) {
            $values = $rawStoragePid;
        } else {
            $values = explode(',', (string)$rawStoragePid);
        }

        $result = [];
        foreach ($values as $value) {
            $value = trim((string)$value);
            if ($value === '') {
                continue;
            }

            if (str_contains($value, '_')) {
                [, $value] = explode('_', $value, 2);
            }

            $pid = (int)$value;
            if ($pid > 0) {
                $result[$pid] = $pid;
            }
        }

        return $result === [] ? null : array_values($result);
    }

    /**
     * Resolves a setting from common key variants.
     *
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    private function resolveSettingValue(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->settings)) {
            return $this->settings[$key];
        }

        $dotKey = 'settings.' . $key;
        if (array_key_exists($dotKey, $this->settings)) {
            return $this->settings[$dotKey];
        }

        if (isset($this->settings['settings']) && is_array($this->settings['settings']) && array_key_exists($key, $this->settings['settings'])) {
            return $this->settings['settings'][$key];
        }

        return $default;
    }

    /**
     * Resolves current frontend page uid.
     */
    private function resolveCurrentPageUid(): int
    {
        if (isset($GLOBALS['TSFE']) && is_object($GLOBALS['TSFE']) && isset($GLOBALS['TSFE']->id)) {
            return (int)$GLOBALS['TSFE']->id;
        }

        return 0;
    }

    /**
     * Resolves the minimum item threshold for rendering search box.
     */
    private function resolveSearchBoxMinItemsToDisplay(): int
    {
        $value = $this->resolveSettingValue('searchBoxMinItemsToDisplay', 26);

        return max(0, (int)$value);
    }
}
