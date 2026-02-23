<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Service\ListAggregationService;
use Psr\Http\Message\ResponseInterface;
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
 * ListTopicsController
 */
class ListTopicsController extends ActionController
{
    public function __construct(
        protected readonly ListAggregationService $listAggregationService,
        protected readonly PersonRepository $personRepository
    ) {
    }

    /**
     * action list
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function listAction(): ResponseInterface
    {
        $displayMode = trim((string)$this->resolveSettingValue('displayMode', 'surnames'));
        if ($displayMode === 'single_person') {
            return $this->redirectToSinglePerson();
        }

        if (!$this->listAggregationService->isSupportedMode($displayMode)) {
            $displayMode = 'surnames';
        }

        $destinationPage = (int)$this->resolveSettingValue('destinationPage', 0);
        if ($destinationPage <= 0) {
            $destinationPage = $this->resolveCurrentPageUid();
        }

        $search = $this->request->hasArgument('search') ? trim((string)$this->request->getArgument('search')) : '';

        $storagePageIds = $this->resolveStoragePageIds();

        if ($search !== '') {
            $matchedTopicUid = $this->resolveTopicUidByExactLabel($displayMode, $search, $storagePageIds);
            if ($matchedTopicUid > 0) {
                return $this->redirectToPersonList($displayMode, '', $destinationPage, $matchedTopicUid);
            }

            $totalCount = $this->personRepository->countPersonsForListMode($displayMode, 0, $search, $storagePageIds);

            if ($totalCount === 1) {
                $personUids = $this->personRepository->findPersonUidsForListMode($displayMode, 0, $search, 1, 0, $storagePageIds);
                $personUid = $personUids[0] ?? 0;
                if ($personUid > 0) {
                    return $this->redirectToFamilyDetail($personUid, $destinationPage);
                }
            }

            return $this->redirectToPersonList($displayMode, $search, $destinationPage);
        }

        $topics = $this->listAggregationService->getTopicAggregates($displayMode, $storagePageIds);
        if ($topics === [] && is_array($storagePageIds)) {
            $storagePageIds = null;
            $topics = $this->listAggregationService->getTopicAggregates($displayMode, $storagePageIds);
        }

        $enrichedTopics = [];
        foreach ($topics as $topic) {
            $singlePersonUid = 0;
            if ((int)$topic['personCount'] === 1) {
                $singlePersonUid = $this->listAggregationService->getSinglePersonUidForTopic(
                    $displayMode,
                    (int)$topic['topicUid'],
                    $storagePageIds
                );

                if ($singlePersonUid <= 0 && is_array($storagePageIds)) {
                    $singlePersonUid = $this->listAggregationService->getSinglePersonUidForTopic(
                        $displayMode,
                        (int)$topic['topicUid'],
                        null
                    );
                }
            }

            $topic['singlePersonUid'] = $singlePersonUid;
            $enrichedTopics[] = $topic;
        }

        $topicsPerPage = $this->resolveListTopicsPerPage();
        $requestedPage = max(1, $this->request->hasArgument('page') ? (int)$this->request->getArgument('page') : 1);
        $totalCount = count($enrichedTopics);
        $totalPages = max(1, (int)ceil($totalCount / $topicsPerPage));
        $currentPage = min($requestedPage, $totalPages);
        $showPager = $totalPages > 1;
        $showSearchBox = $totalCount > $this->resolveSearchBoxMinItemsToDisplay();
        $offset = ($currentPage - 1) * $topicsPerPage;
        $pagedTopics = array_slice($enrichedTopics, $offset, $topicsPerPage);
        $pager = $this->buildPager($currentPage, $totalPages, $this->resolvePagerMaxPageLinks());

        $this->view->assignMultiple([
            'displayMode' => $displayMode,
            'topics' => $pagedTopics,
            'topicTitle' => $this->resolveTopicTitle($displayMode),
            'destinationPage' => $destinationPage,
            'search' => $search,
            'showPager' => $showPager,
            'showSearchBox' => $showSearchBox,
            'totalCount' => $totalCount,
            'displayedCount' => count($pagedTopics),
            'pager' => $pager,
        ]);

        return $this->htmlResponse();
    }

    /**
     * Resolves a human-readable title for topic list modes.
     *
     * @param string $displayMode
     */
    private function resolveTopicTitle(string $displayMode): string
    {
        return match ($displayMode) {
            'surnames' => 'Surnames',
            'givennames' => 'Given names',
            'birthplaces' => 'Birthplaces',
            'livingplaces' => 'Living places',
            'professions' => 'Professions',
            'birthyears' => 'Birth years',
            default => 'Topics',
        };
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
     * Redirects search results to FamilyDetail show action.
     */
    private function redirectToFamilyDetail(int $personUid, int $destinationPage): ResponseInterface
    {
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

    /**
     * Redirects search results to PersonList list action.
     */
    private function redirectToPersonList(string $displayMode, string $search, int $destinationPage, int $topicUid = 0): ResponseInterface
    {
        $uriBuilder = $this->uriBuilder->reset();
        if ($destinationPage > 0) {
            $uriBuilder->setTargetPageUid($destinationPage);
        }

        $arguments = [
            'displayMode' => $displayMode,
            'search' => $search,
        ];
        if ($topicUid > 0) {
            $arguments['topicUid'] = $topicUid;
        }

        $uri = $uriBuilder->uriFor(
            'list',
            $arguments,
            'Person',
            'Genealogy',
            'TopicIndex'
        );

        return $this->redirectToUri($uri, 303);
    }

    /**
     * Resolves topic uid by exact topic label match for current mode.
     */
    private function resolveTopicUidByExactLabel(string $displayMode, string $search, ?array $storagePageIds): int
    {
        $needle = trim($search);
        if ($needle === '') {
            return 0;
        }

        $topics = $this->listAggregationService->getTopicAggregates($displayMode, $storagePageIds);
        if ($topics === [] && is_array($storagePageIds)) {
            $topics = $this->listAggregationService->getTopicAggregates($displayMode, null);
        }

        $normalizedNeedle = mb_strtolower($needle);
        $matchedTopicUid = 0;
        foreach ($topics as $topic) {
            $label = trim((string)($topic['topicLabel'] ?? ''));
            if ($label === '' || mb_strtolower($label) !== $normalizedNeedle) {
                continue;
            }

            $topicUid = (int)($topic['topicUid'] ?? 0);
            if ($topicUid <= 0) {
                continue;
            }

            if ($matchedTopicUid > 0 && $matchedTopicUid !== $topicUid) {
                return 0;
            }

            $matchedTopicUid = $topicUid;
        }

        return $matchedTopicUid;
    }

    /**
     * Redirects single_person display mode to person show action.
     */
    private function redirectToSinglePerson(): ResponseInterface
    {
        $personUid = $this->resolveSinglePersonUid();
        if ($personUid <= 0) {
            return $this->htmlResponse();
        }

        $destinationPage = (int)$this->resolveSettingValue('destinationPage', 0);
        if ($destinationPage <= 0) {
            $destinationPage = $this->resolveCurrentPageUid();
        }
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

    /**
     * Resolves single person uid from FlexForm value.
     */
    private function resolveSinglePersonUid(): int
    {
        $value = $this->resolveSettingValue('singlePerson', 0);
        if (is_int($value) || is_float($value)) {
            return max(0, (int)$value);
        }

        $value = trim((string)$value);
        if ($value === '') {
            return 0;
        }

        if (str_contains($value, '_')) {
            [, $value] = explode('_', $value, 2);
        }

        return max(0, (int)$value);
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
     * Resolves topic list page size from settings.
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
