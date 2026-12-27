<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Service\FamilyGraphService;
use KBM\Genealogy\Service\LineageSortingService;
use KBM\Genealogy\Service\LineageTraversalService;
use KBM\Genealogy\Service\ListAggregationService;
use KBM\Genealogy\Service\PersonRelationLoader;
use KBM\Genealogy\Service\TreeSettingsService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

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
class PersonController extends AbstractFrontendController
{
    public function __construct(
        PersonRepository $personRepository,
        ListAggregationService $listAggregationService,
        TreeSettingsService $treeSettingsService,
        protected readonly PersonRelationLoader $personRelationLoader,
        protected readonly FamilyGraphService $familyGraphService,
        protected readonly LineageTraversalService $lineageTraversalService,
        protected readonly LineageSortingService $lineageSortingService
    ) {
        parent::__construct($personRepository, $listAggregationService, $treeSettingsService);
    }

    /**
     * Tags the page for the cache.
     */
    protected function initializeAction(): void
    {
        parent::initializeAction();
        $this->addCacheTags();
    }

    /**
     * Makes TYPO3 render the cached page again whenever any person or relation is saved.
     *
     * By default this only happens for records that are already shown on the page. A new child or a new
     * marriage would be missing until someone clears the cache. The same applies to changed settings in the folder of
     * the family tree.
     */
    private function addCacheTags(): void
    {
        $this->request->getAttribute('frontend.cache.collector')?->addCacheTags(
            new CacheTag('tx_genealogy_domain_model_person'),
            new CacheTag('tx_genealogy_domain_model_marriage'),
            new CacheTag('tx_genealogy_domain_model_furtherrelation'),
            ...array_map(
                static fn (string $tag): CacheTag => new CacheTag($tag),
                $this->treeSettingsService->getCacheTags($this->resolveTreeFolders())
            )
        );
    }

    /**
     * action list
     */
    public function listAction(): ResponseInterface
    {
        $displayMode = $this->resolveDisplayMode();
        $topicUid = $this->resolveIntArgument('topicUid');
        $search = $this->resolveStringArgument('search');
        $storagePageIds = $this->resolveStoragePageIds();
        $destinationPage = $this->resolveDestinationPage();

        $totalCount = $this->personRepository->countPersonsForListMode(
            $displayMode,
            $topicUid,
            $search,
            $storagePageIds,
            searchInLabelNameOnly: true
        );
        $itemsPerPage = $this->resolveIntSetting('listTopicsPerPage', 50, 1);
        $pager = $this->buildPager($totalCount, $itemsPerPage);
        $personUids = $this->personRepository->findPersonUidsForListMode(
            $displayMode,
            $topicUid,
            $search,
            limit: $itemsPerPage,
            offset: ($pager['currentPage'] - 1) * $itemsPerPage,
            storagePageIds: $storagePageIds,
            searchInLabelNameOnly: true
        );

        // Skip the list if the search has exactly one result and this person may be shown.
        if (
            $search !== '' && $totalCount === 1 && $personUids !== []
            && $this->personRepository->isUidVisibleByCurrentPolicy($personUids[0])
        ) {
            return $this->redirectToPersonAction('show', ['person' => $personUids[0]], $destinationPage);
        }

        $people = $this->personRepository->findByUids($personUids);
        $this->preparePeople($people);
        $this->personRelationLoader->load($people, withPlaces: true);

        $this->view->assignMultiple([
            'people' => array_map(
                fn (Person $person): array => ['person' => $person, 'isVisible' => $this->personRepository->isVisible($person)],
                array_values($people)
            ),
            'displayMode' => $displayMode,
            'topicUid' => $topicUid,
            'destinationPage' => $destinationPage,
            'listPageUid' => $this->resolveCurrentPageUid(),
            'selectedTopic' => $this->listAggregationService->getTopicAggregate($displayMode, $topicUid, $storagePageIds),
            'search' => $search,
            'showSearchBox' => $totalCount > $this->resolveIntSetting('searchBoxMinItemsToDisplay', 26),
            'showPager' => $pager['totalPages'] > 1,
            'totalCount' => $totalCount,
            'displayedCount' => count($people),
            'pager' => $pager,
        ]);

        return $this->htmlResponse();
    }

    /**
     * action show
     */
    public function showAction(Person $person): ResponseInterface
    {
        if (!$this->personRepository->isUidVisibleByCurrentPolicy((int)$person->getUid())) {
            return $this->redirect('list');
        }

        $family = $this->familyGraphService->buildFamily($person);
        $people = [$person, ...$family['people']];
        $this->preparePeople($people);
        $this->personRelationLoader->load($people, withPlaces: true, withImages: true);

        $this->assignPersonAndNavigation($person);
        $this->view->assignMultiple([
            'spouseChildrenGroups' => $family['spouseChildrenGroups'],
            'father' => $family['father'],
            'mother' => $family['mother'],
            'siblingsWithSelf' => $family['siblingsWithSelf'],
            'furtherRelations' => $family['furtherRelations'],
        ]);

        return $this->htmlResponse();
    }

    /**
     * action progeny
     */
    public function progenyAction(Person $person): ResponseInterface
    {
        if (!$this->personRepository->isUidVisibleByCurrentPolicy((int)$person->getUid())) {
            return $this->redirect('list');
        }

        $sortMode = $this->resolveSortMode('progenySortMode', ['families', 'generations']);
        $lineageRows = $this->lineageSortingService->sortProgeny(
            $this->lineageTraversalService->findProgeny($person),
            $sortMode
        );

        $this->assignPersonAndNavigation($person);
        $this->assignLineage($person, 'progeny', $lineageRows);

        return $this->htmlResponse();
    }

    /**
     * action ancestors
     */
    public function ancestorsAction(Person $person): ResponseInterface
    {
        if (!$this->personRepository->isUidVisibleByCurrentPolicy((int)$person->getUid())) {
            return $this->redirect('list');
        }

        $sortMode = $this->resolveSortMode('ancestorsSortMode', ['kekule', 'generations', 'parents']);
        $lineageRows = $this->lineageSortingService->sortAncestors(
            $this->lineageTraversalService->findAncestors($person),
            $sortMode
        );

        $this->assignPersonAndNavigation($person);
        $this->assignLineage($person, 'ancestors', $lineageRows);
        $this->view->assign('ancestorsSortMode', $sortMode);

        return $this->htmlResponse();
    }

    /**
     * action new
     */
    public function newAction(): ResponseInterface
    {
        return $this->htmlResponse();
    }

    /**
     * action create
     */
    public function createAction(Person $newPerson)
    {
        $this->addFlashMessage('The object was created. Please be aware that this action is publicly accessible unless you implement an access check. See https://docs.typo3.org/p/friendsoftypo3/extension-builder/master/en-us/User/Index.html', '', ContextualFeedbackSeverity::WARNING);
        $this->personRepository->add($newPerson);
        $this->redirect('list');
    }

    /**
     * action edit
     *
     * @TYPO3\CMS\Extbase\Annotation\IgnoreValidation("person")
     */
    public function editAction(Person $person): ResponseInterface
    {
        $this->view->assign('person', $person);
        return $this->htmlResponse();
    }

    /**
     * action update
     */
    public function updateAction(Person $person)
    {
        $this->addFlashMessage('The object was updated. Please be aware that this action is publicly accessible unless you implement an access check. See https://docs.typo3.org/p/friendsoftypo3/extension-builder/master/en-us/User/Index.html', '', ContextualFeedbackSeverity::WARNING);
        $this->personRepository->update($person);
        $this->redirect('list');
    }

    /**
     * action delete
     */
    public function deleteAction(Person $person)
    {
        $this->addFlashMessage('The object was deleted. Please be aware that this action is publicly accessible unless you implement an access check. See https://docs.typo3.org/p/friendsoftypo3/extension-builder/master/en-us/User/Index.html', '', ContextualFeedbackSeverity::WARNING);
        $this->personRepository->remove($person);
        $this->redirect('list');
    }

    /**
     * Resolves display mode from request or settings with safe fallback.
     */
    private function resolveDisplayMode(): string
    {
        $displayMode = $this->request->hasArgument('displayMode')
            ? $this->resolveStringArgument('displayMode')
            : trim((string)$this->resolveSettingValue('displayMode', 'surnames'));

        return $this->normalizeDisplayMode($displayMode);
    }

    /**
     * Resolves a configured sort mode. The first supported mode is the default.
     *
     * @param non-empty-list<string> $supportedModes
     */
    private function resolveSortMode(string $settingName, array $supportedModes): string
    {
        $sortMode = trim((string)$this->resolveSettingValue($settingName));

        return in_array($sortMode, $supportedModes, true) ? $sortMode : $supportedModes[0];
    }

    /**
     * Applies the display settings to people before they are rendered.
     *
     * @param iterable<Person> $people
     */
    private function preparePeople(iterable $people): void
    {
        $aliveMaxAge = $this->resolveIntSetting('aliveMaxAge', 100, 1);
        $lastModifiedDateFormat = (string)$this->resolveSettingValue('lastModifiedDateFormat', 'd.m.Y');

        foreach ($people as $person) {
            $person->setAliveMaxAge($aliveMaxAge);
            $person->setLastModifiedDateFormat($lastModifiedDateFormat);
        }
    }

    /**
     * Assigns the main person of a detail view and the way back to the list the visitor came from.
     */
    private function assignPersonAndNavigation(Person $person): void
    {
        $destinationPage = $this->resolveDestinationPage();
        $returnPageUid = $this->resolveIntArgument('returnPageUid');

        $this->view->assignMultiple([
            'person' => $person,
            'destinationPage' => $destinationPage,
            'backPageUid' => $returnPageUid > 0 ? $returnPageUid : $destinationPage,
            'backArguments' => [
                'displayMode' => $this->resolveStringArgument('returnDisplayMode') ?: $this->resolveDisplayMode(),
                'topicUid' => $this->resolveIntArgument('returnTopicUid'),
                'search' => $this->resolveStringArgument('returnSearch'),
                'page' => max(1, $this->resolveIntArgument('returnListPage', 1)),
            ],
        ]);
    }

    /**
     * Assigns the rows of a lineage view. The main person is displayed separately and not part of the list.
     *
     * @param list<array<string, mixed>> $lineageRows
     */
    private function assignLineage(Person $person, string $lineageMode, array $lineageRows): void
    {
        $lineageRows = array_values(array_filter($lineageRows, static fn (array $row): bool => $row['generation'] > 0));

        $people = [$person, ...array_filter(array_column($lineageRows, 'person'))];
        $this->preparePeople($people);
        $this->personRelationLoader->load($people, withPlaces: true);

        $this->view->assignMultiple([
            'lineageMode' => $lineageMode,
            'lineageRows' => $lineageRows,
            // People who appear several times count only once.
            'lineageCount' => count(array_unique(array_column($lineageRows, 'uid'))),
        ]);
    }
}
