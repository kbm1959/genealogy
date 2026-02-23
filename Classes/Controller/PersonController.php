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
        $itemsPerPage = $this->resolveListTopicsPerPage();
        $requestedPage = max(1, $this->resolveIntArgument('page', 1));
        $storagePageIds = $this->resolveStoragePageIds();
        $listPageUid = $this->resolveCurrentPageUid();
        $destinationPage = (int)$this->resolveSettingValue('destinationPage', 0);
        if ($destinationPage <= 0) {
            $destinationPage = $listPageUid;
        }

        $isScopedSearch = $search !== '';
        if ($isScopedSearch) {
            $baseUids = $this->personRepository->findPersonUidsForListMode(
                $displayMode,
                $topicUid,
                '',
                0,
                0,
                $storagePageIds,
                true
            );
            $matchingScopedUids = $this->personRepository->findPersonUidsInUniverseByLabelSearch($baseUids, $search);
            $totalCount = count($matchingScopedUids);
        } else {
            $totalCount = $this->personRepository->countPersonsForListMode($displayMode, $topicUid, $search, $storagePageIds, true);
        }

        $totalPages = max(1, (int)ceil($totalCount / $itemsPerPage));
        $currentPage = min($requestedPage, $totalPages);
        $offset = ($currentPage - 1) * $itemsPerPage;

        if ($search !== '' && $totalCount === 1) {
            $personUid = $isScopedSearch
                ? (int)($matchingScopedUids[0] ?? 0)
                : (int)(($this->personRepository->findPersonUidsForListMode($displayMode, $topicUid, $search, 1, 0, $storagePageIds, true))[0] ?? 0);
            if ($personUid > 0) {
                $uriBuilder = $this->uriBuilder->reset();
                if ($destinationPage > 0) {
                    $uriBuilder->setTargetPageUid($destinationPage);
                }

                $uri = $uriBuilder->uriFor(
                    'show',
                    ['person' => $personUid],
                    'Person',
                    'Genealogy',
                    'TopicIndex'
                );

                return $this->redirectToUri($uri, 303);
            }
        }

        if ($isScopedSearch) {
            $personUids = array_slice($matchingScopedUids, $offset, $itemsPerPage);
        } else {
            $personUids = $this->personRepository->findPersonUidsForListMode(
                $displayMode,
                $topicUid,
                $search,
                $itemsPerPage,
                $offset,
                $storagePageIds,
                true
            );
        }
        $people = $this->personRepository->findByUidListInOrder($personUids);

        $topicAggregates = $this->listAggregationService->getTopicAggregates($displayMode, $storagePageIds);
        $selectedTopic = null;
        foreach ($topicAggregates as $topicAggregate) {
            if ((int)$topicAggregate['topicUid'] === $topicUid) {
                $selectedTopic = $topicAggregate;
                break;
            }
        }

        $showPager = $totalPages > 1;
        $showSearchBox = $totalCount > $this->resolveSearchBoxMinItemsToDisplay();
        $pager = $this->buildPager($currentPage, $totalPages, $this->resolvePagerMaxPageLinks());

        $this->view->assignMultiple([
            'people' => $people,
            'displayMode' => $displayMode,
            'topicUid' => $topicUid,
            'destinationPage' => $destinationPage,
            'listPageUid' => $listPageUid,
            'selectedTopic' => $selectedTopic,
            'search' => $search,
            'showSearchBox' => $showSearchBox,
            'showPager' => $showPager,
            'totalCount' => $totalCount,
            'displayedCount' => count($people),
            'pager' => $pager,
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
        if ($destinationPage <= 0) {
            $destinationPage = $this->resolveCurrentPageUid();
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

    /**
     * Resolves list page size from settings.
     */
    private function resolveListTopicsPerPage(): int
    {
        $value = $this->resolveSettingValue('listTopicsPerPage', 50);

        return max(1, (int)$value);
    }

    /**
     * Resolves max count of numeric page links shown in the pager.
     */
    private function resolvePagerMaxPageLinks(): int
    {
        $value = $this->resolveSettingValue('pagerMaxPageLinks', 9);

        return max(1, (int)$value);
    }

    /**
     * Builds pager metadata including centered numeric page links.
     *
     * @return array<string, mixed>
     */
    private function buildPager(int $currentPage, int $totalPages, int $maxPageLinks): array
    {
        $windowStart = 1;
        $windowEnd = $totalPages;

        if ($totalPages > $maxPageLinks) {
            $halfWindow = (int)floor($maxPageLinks / 2);
            $windowStart = $currentPage - $halfWindow;
            $windowEnd = $windowStart + $maxPageLinks - 1;

            if ($windowStart < 1) {
                $windowStart = 1;
                $windowEnd = $maxPageLinks;
            }

            if ($windowEnd > $totalPages) {
                $windowEnd = $totalPages;
                $windowStart = max(1, $windowEnd - $maxPageLinks + 1);
            }
        }

        return [
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'hasPrevious' => $currentPage > 1,
            'hasNext' => $currentPage < $totalPages,
            'previousPage' => max(1, $currentPage - 1),
            'nextPage' => min($totalPages, $currentPage + 1),
            'pageLinks' => range($windowStart, $windowEnd),
        ];
    }
}
