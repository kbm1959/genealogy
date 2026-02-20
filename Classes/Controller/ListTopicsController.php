<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use Doctrine\DBAL\ParameterType;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Service\ListAggregationService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;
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
        if (!$this->listAggregationService->isSupportedMode($displayMode)) {
            $displayMode = 'surnames';
        }

        $destinationPage = (int)$this->resolveSettingValue('destinationPage', 0);
        $configuredFamilyDetailPage = (int)$this->resolveSettingValue('familyDetailPage', 0);
        $familyDetailPage = $configuredFamilyDetailPage > 0
            ? $configuredFamilyDetailPage
            : $this->resolveFamilyDetailPageUid($destinationPage);

        $search = $this->request->hasArgument('search') ? trim((string)$this->request->getArgument('search')) : '';

        $storagePageIds = $this->resolveStoragePageIds();

        if ($search !== '') {
            $totalCount = $this->personRepository->countPersonsForListMode($displayMode, 0, $search, $storagePageIds);
            if ($totalCount === 0 && is_array($storagePageIds)) {
                $storagePageIds = null;
                $totalCount = $this->personRepository->countPersonsForListMode($displayMode, 0, $search, $storagePageIds);
            }

            if ($totalCount === 1) {
                $personUids = $this->personRepository->findPersonUidsForListMode($displayMode, 0, $search, 1, 0, $storagePageIds);
                $personUid = $personUids[0] ?? 0;
                if ($personUid > 0) {
                    return $this->redirectToFamilyDetail($personUid, $familyDetailPage);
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
            'familyDetailPage' => $familyDetailPage,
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
     * Resolves a page uid that contains the FamilyDetail plugin CType.
     *
     * If the configured destination page already contains a FamilyDetail content
     * element, it is used. Otherwise the first available FamilyDetail page is
     * used as fallback.
     */
    private function resolveFamilyDetailPageUid(int $destinationPage): int
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('tt_content');

        if ($destinationPage > 0) {
            $configuredRow = $queryBuilder
                ->select('uid')
                ->from('tt_content')
                ->where(
                    $queryBuilder->expr()->and(
                        $queryBuilder->expr()->eq('pid', $queryBuilder->createNamedParameter($destinationPage, ParameterType::INTEGER)),
                        $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('genealogy_familydetail')),
                        $queryBuilder->expr()->eq('deleted', 0),
                        $queryBuilder->expr()->eq('hidden', 0)
                    )
                )
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchAssociative();

            if (is_array($configuredRow)) {
                return $destinationPage;
            }
        }

        $fallbackQueryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)
            ->getQueryBuilderForTable('tt_content');

        $fallbackRow = $fallbackQueryBuilder
            ->select('pid')
            ->from('tt_content')
            ->where(
                $fallbackQueryBuilder->expr()->and(
                    $fallbackQueryBuilder->expr()->eq('CType', $fallbackQueryBuilder->createNamedParameter('genealogy_familydetail')),
                    $fallbackQueryBuilder->expr()->eq('deleted', 0),
                    $fallbackQueryBuilder->expr()->eq('hidden', 0)
                )
            )
            ->orderBy('pid', 'ASC')
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        if (is_array($fallbackRow)) {
            return (int)$fallbackRow['pid'];
        }

        return max(0, $destinationPage);
    }

    /**
     * Redirects search results to FamilyDetail show action.
     */
    private function redirectToFamilyDetail(int $personUid, int $familyDetailPage): ResponseInterface
    {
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

    /**
     * Redirects search results to PersonList list action.
     */
    private function redirectToPersonList(string $displayMode, string $search, int $destinationPage): ResponseInterface
    {
        $uriBuilder = $this->uriBuilder->reset();
        if ($destinationPage > 0) {
            $uriBuilder->setTargetPageUid($destinationPage);
        }

        $uri = $uriBuilder->uriFor(
            'list',
            [
                'displayMode' => $displayMode,
                'search' => $search,
            ],
            'Person',
            'Genealogy',
            'PersonList'
        );

        return $this->redirectToUri($uri, 303);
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
