<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use Psr\Http\Message\ResponseInterface;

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
class ListTopicsController extends AbstractFrontendController
{
    /** Types for the links [ref], see {@see ReferenceController::TYPES} */
    private const REFERENCE_TYPES = [
        'surnames' => 'surname',
        'givennames' => 'givenname',
        'birthplaces' => 'location',
        'livingplaces' => 'location',
    ];

    /**
     * action list
     */
    public function listAction(): ResponseInterface
    {
        $displayMode = trim((string)$this->resolveSettingValue('displayMode', 'surnames'));
        if ($displayMode === 'single_person') {
            return $this->redirectToSinglePerson();
        }

        $displayMode = $this->normalizeDisplayMode($displayMode);
        $search = $this->resolveStringArgument('search');
        if ($search !== '') {
            return $this->redirectToSearchResult($displayMode, $search);
        }

        $topics = $this->listAggregationService->getTopicAggregates($displayMode, $this->resolveStoragePageIds());
        $totalCount = count($topics);
        $topicsPerPage = $this->resolveIntSetting('listTopicsPerPage', 50, 1);
        $pager = $this->buildPager($totalCount, $topicsPerPage);
        $pagedTopics = array_slice($topics, ($pager['currentPage'] - 1) * $topicsPerPage, $topicsPerPage);

        $this->view->assignMultiple([
            'displayMode' => $displayMode,
            'topics' => $pagedTopics,
            'referenceType' => self::REFERENCE_TYPES[$displayMode] ?? '',
            'references' => $this->findReferences($displayMode),
            'topicTitle' => $this->resolveTopicTitle($displayMode),
            'destinationPage' => $this->resolveDestinationPage(),
            'search' => $search,
            'showPager' => $pager['totalPages'] > 1,
            'showSearchBox' => $totalCount > $this->resolveIntSetting('searchBoxMinItemsToDisplay', 26),
            'totalCount' => $totalCount,
            'displayedCount' => count($pagedTopics),
            'pager' => $pager,
        ]);

        return $this->htmlResponse();
    }

    /**
     * Returns the topics with a further explanation.
     *
     * @return array<int, true> By uid of the topic
     */
    private function findReferences(string $displayMode): array
    {
        return isset(self::REFERENCE_TYPES[$displayMode]) && $this->resolveIntSetting('showReferenceLink', 0) === 1
            ? $this->personRepository->findTopicsWithSource($displayMode)
            : [];
    }

    /**
     * Resolves a human-readable title for topic list modes.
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
     * Redirects to the topic with this name, to the only matching person or to the list of matching people.
     */
    private function redirectToSearchResult(string $displayMode, string $search): ResponseInterface
    {
        $destinationPage = $this->resolveDestinationPage();
        if ($displayMode === 'surnames' && $this->personRepository->isFurtherSurname($search, $this->resolveStoragePageIds())) {
            // The list of the surname would not contain the people who have it as a further name.
            return $this->redirectToPersonAction('list', ['displayMode' => $displayMode, 'search' => $search], $destinationPage);
        }

        $topicUid = $this->findTopicUidByExactLabel($displayMode, $search);
        if ($topicUid > 0) {
            return $this->redirectToPersonAction(
                'list',
                ['displayMode' => $displayMode, 'search' => '', 'topicUid' => $topicUid],
                $destinationPage
            );
        }

        // Two uids are enough to find out whether there is exactly one match.
        $personUids = $this->personRepository->findPersonUidsForListMode(
            $displayMode,
            0,
            $search,
            limit: 2,
            storagePageIds: $this->resolveStoragePageIds()
        );
        if (count($personUids) === 1 && $this->personRepository->isUidVisibleByCurrentPolicy($personUids[0])) {
            return $this->redirectToPersonAction('show', ['person' => $personUids[0]], $destinationPage);
        }

        return $this->redirectToPersonAction('list', ['displayMode' => $displayMode, 'search' => $search], $destinationPage);
    }

    /**
     * Returns the uid of the topic with this name, or 0 if there is none or the name is ambiguous.
     */
    private function findTopicUidByExactLabel(string $displayMode, string $label): int
    {
        $label = mb_strtolower($label);
        $matchingTopics = array_filter(
            $this->listAggregationService->getTopicAggregates($displayMode, $this->resolveStoragePageIds()),
            static fn (array $topic): bool => mb_strtolower($topic['topicLabel']) === $label
        );

        return count($matchingTopics) === 1 ? reset($matchingTopics)['topicUid'] : 0;
    }

    /**
     * Redirects single_person display mode to person show action.
     */
    private function redirectToSinglePerson(): ResponseInterface
    {
        $personUid = $this->extractRecordUid($this->resolveSettingValue('singlePerson', 0));
        if ($personUid <= 0) {
            return $this->htmlResponse();
        }

        return $this->redirectToPersonAction('show', ['person' => $personUid], $this->resolveDestinationPage());
    }
}
