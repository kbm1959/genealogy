<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;


use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Service\ListAggregationService;
use KBM\Genealogy\Service\LineageTraversalService;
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
        protected readonly ListAggregationService $listAggregationService,
        protected readonly LineageTraversalService $lineageTraversalService
    ) {
    }

    /**
     * action list
     *
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function listAction(): ResponseInterface
    {
        $privacyPolicy = $this->resolvePrivacyPolicy();
        $this->personRepository->setPrivacyPolicy($privacyPolicy);

        $aliveMaxAge = (int)$privacyPolicy['aliveMaxAge'];
        $lastModifiedDateFormat = $this->resolveLastModifiedDateFormat();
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
        $this->applyAliveMaxAgeToPeople($people, $aliveMaxAge);
        $this->applyLastModifiedDateFormatToPeople($people, $lastModifiedDateFormat);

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
        $privacyPolicy = $this->resolvePrivacyPolicy();
        $this->personRepository->setPrivacyPolicy($privacyPolicy);

        if (!$this->personRepository->isUidVisibleByCurrentPolicy((int)$person->getUid())) {
            return $this->redirect('list');
        }

        $aliveMaxAge = (int)$privacyPolicy['aliveMaxAge'];
        $lastModifiedDateFormat = $this->resolveLastModifiedDateFormat();
        $this->applyAliveMaxAgeToPeople([$person], $aliveMaxAge);
        $this->applyLastModifiedDateFormatToPeople([$person], $lastModifiedDateFormat);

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

        $personUid = (int)$person->getUid();

        $spouseIds = $this->personRepository->findSpouseIds($personUid);
        $visibleSpouses = $this->personRepository->findByUidListInOrder($spouseIds);
        $spouses = $this->personRepository->findByUidListInOrderIgnoringPrivacy($spouseIds);
        $this->applyAliveMaxAgeToPeople($spouses, $aliveMaxAge);
        $this->applyLastModifiedDateFormatToPeople($spouses, $lastModifiedDateFormat);
        $visibleSpouseUidMap = [];
        foreach ($visibleSpouses as $visibleSpouse) {
            $visibleSpouseUidMap[(int)$visibleSpouse->getUid()] = true;
        }

        $childrenBySpouseUid = [];
        $visibleChildren = $this->personRepository->findChildrenOfPerson($personUid);
        $visibleChildUidMap = [];
        foreach ($visibleChildren as $visibleChild) {
            $visibleChildUidMap[(int)$visibleChild->getUid()] = true;
        }

        foreach ($this->personRepository->findChildrenOfPersonIgnoringPrivacy($personUid) as $child) {
            $this->applyAliveMaxAgeToPeople([$child], $aliveMaxAge);
            $this->applyLastModifiedDateFormatToPeople([$child], $lastModifiedDateFormat);
            $childUid = (int)$child->getUid();
            $fatherUid = $this->extractRelatedPersonUid($child->getFather());
            $motherUid = $this->extractRelatedPersonUid($child->getMother());

            $spouseUid = 0;
            if ($fatherUid === $personUid) {
                $spouseUid = $motherUid;
            } elseif ($motherUid === $personUid) {
                $spouseUid = $fatherUid;
            }

            $childRow = [
                'uid' => $childUid,
                'person' => $child,
                'isVisible' => isset($visibleChildUidMap[$childUid]),
            ];

            if ($spouseUid > 0) {
                $childrenBySpouseUid[$spouseUid][] = $childRow;
            } else {
                $childrenBySpouseUid[0][] = $childRow;
            }
        }

        $spouseChildrenGroups = [];
        foreach ($spouses as $spouse) {
            $spouseUid = (int)$spouse->getUid();
            $spouseChildrenGroups[] = [
                'spouse' => [
                    'uid' => $spouseUid,
                    'person' => $spouse,
                    'isVisible' => isset($visibleSpouseUidMap[$spouseUid]),
                ],
                'children' => $childrenBySpouseUid[$spouseUid] ?? [],
            ];
        }

        if (($childrenBySpouseUid[0] ?? []) !== []) {
            $spouseChildrenGroups[] = [
                'spouse' => null,
                'children' => $childrenBySpouseUid[0],
            ];
        }

        $parentIds = $this->personRepository->findParentIds($personUid);
        $parentUidList = [];
        if (($parentIds['father'] ?? null) !== null) {
            $parentUidList[] = (int)$parentIds['father'];
        }
        if (($parentIds['mother'] ?? null) !== null) {
            $parentUidList[] = (int)$parentIds['mother'];
        }
        $visibleParents = $this->personRepository->findByUidListInOrder($parentUidList);
        $parents = $this->personRepository->findByUidListInOrderIgnoringPrivacy($parentUidList);

        $visibleParentUidMap = [];
        foreach ($visibleParents as $visibleParent) {
            $visibleParentUidMap[(int)$visibleParent->getUid()] = true;
        }

        $parentsByUid = [];
        foreach ($parents as $parent) {
            $parentsByUid[(int)$parent->getUid()] = $parent;
        }

        $father = null;
        $mother = null;
        $fatherUid = (int)($parentIds['father'] ?? 0);
        if ($fatherUid > 0 && isset($parentsByUid[$fatherUid])) {
            $father = [
                'uid' => $fatherUid,
                'person' => $parentsByUid[$fatherUid],
                'isVisible' => isset($visibleParentUidMap[$fatherUid]),
            ];
        }
        $motherUid = (int)($parentIds['mother'] ?? 0);
        if ($motherUid > 0 && isset($parentsByUid[$motherUid])) {
            $mother = [
                'uid' => $motherUid,
                'person' => $parentsByUid[$motherUid],
                'isVisible' => isset($visibleParentUidMap[$motherUid]),
            ];
        }
        $this->applyAliveMaxAgeToPeople($parents, $aliveMaxAge);
        $this->applyLastModifiedDateFormatToPeople($parents, $lastModifiedDateFormat);

        $visibleSiblings = $this->personRepository->findSiblingsOfPerson($personUid);
        $siblings = $this->personRepository->findSiblingsOfPersonIgnoringPrivacy($personUid);
        $this->applyAliveMaxAgeToPeople($siblings, $aliveMaxAge);
        $this->applyLastModifiedDateFormatToPeople($siblings, $lastModifiedDateFormat);

        $visibleSiblingUidMap = [];
        foreach ($visibleSiblings as $visibleSibling) {
            $visibleSiblingUidMap[(int)$visibleSibling->getUid()] = true;
        }
        $siblingsWithSelf = [];
        foreach ($siblings as $sibling) {
            $siblingsWithSelf[] = [
                'person' => $sibling,
                'isSelf' => false,
                'isVisible' => isset($visibleSiblingUidMap[(int)$sibling->getUid()]),
                'uid' => (int)$sibling->getUid(),
            ];
        }
        $siblingsWithSelf[] = [
            'person' => $person,
            'isSelf' => true,
            'isVisible' => true,
            'uid' => (int)$person->getUid(),
        ];
        usort(
            $siblingsWithSelf,
            static function (array $left, array $right): int {
                /** @var \KBM\Genealogy\Domain\Model\Person $leftPerson */
                $leftPerson = $left['person'];
                /** @var \KBM\Genealogy\Domain\Model\Person $rightPerson */
                $rightPerson = $right['person'];

                $birthYearDiff = (int)$leftPerson->getBirthYear() <=> (int)$rightPerson->getBirthYear();
                if ($birthYearDiff !== 0) {
                    return $birthYearDiff;
                }

                return (int)$leftPerson->getUid() <=> (int)$rightPerson->getUid();
            }
        );

        $furtherRelationIds = $this->personRepository->findFurtherRelationIds($personUid);
        $visibleFurtherRelations = $this->personRepository->findByUidListInOrder($furtherRelationIds);
        $furtherRelations = $this->personRepository->findByUidListInOrderIgnoringPrivacy($furtherRelationIds);
        $this->applyAliveMaxAgeToPeople($furtherRelations, $aliveMaxAge);
        $this->applyLastModifiedDateFormatToPeople($furtherRelations, $lastModifiedDateFormat);

        $visibleFurtherRelationUidMap = [];
        foreach ($visibleFurtherRelations as $visibleFurtherRelation) {
            $visibleFurtherRelationUidMap[(int)$visibleFurtherRelation->getUid()] = true;
        }

        $furtherRelationRows = [];
        foreach ($furtherRelations as $furtherRelation) {
            $relationUid = (int)$furtherRelation->getUid();
            $furtherRelationRows[] = [
                'uid' => $relationUid,
                'person' => $furtherRelation,
                'isVisible' => isset($visibleFurtherRelationUidMap[$relationUid]),
            ];
        }

        $this->view->assignMultiple([
            'person' => $person,
            'destinationPage' => $destinationPage,
            'backPageUid' => $backPageUid,
            'backArguments' => $backArguments,
            'spouseChildrenGroups' => $spouseChildrenGroups,
            'father' => $father,
            'mother' => $mother,
            'siblingsWithSelf' => $siblingsWithSelf,
            'furtherRelations' => $furtherRelationRows,
        ]);
        return $this->htmlResponse();
    }

    /**
     * action progeny
     *
     * @param \KBM\Genealogy\Domain\Model\Person $person
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function progenyAction(\KBM\Genealogy\Domain\Model\Person $person): ResponseInterface
    {
        $privacyPolicy = $this->resolvePrivacyPolicy();
        $this->personRepository->setPrivacyPolicy($privacyPolicy);

        if (!$this->personRepository->isUidVisibleByCurrentPolicy((int)$person->getUid())) {
            return $this->redirect('list');
        }

        $aliveMaxAge = (int)$privacyPolicy['aliveMaxAge'];
        $lastModifiedDateFormat = $this->resolveLastModifiedDateFormat();
        $this->applyAliveMaxAgeToPeople([$person], $aliveMaxAge);
        $this->applyLastModifiedDateFormatToPeople([$person], $lastModifiedDateFormat);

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

        $lineageRows = $this->lineageTraversalService->buildProgenyInput((int)$person->getUid());
        $lineageRows = $this->sortLineageRows($lineageRows, 'progeny', $this->resolveProgenySortMode());
        $lineageList = $this->prepareLineageList($lineageRows, $aliveMaxAge, $lastModifiedDateFormat);

        $this->view->assignMultiple([
            'person' => $person,
            'lineageMode' => 'progeny',
            'lineageRows' => $lineageList,
            'destinationPage' => $destinationPage,
            'backPageUid' => $backPageUid,
            'backArguments' => $backArguments,
        ]);

        return $this->htmlResponse();
    }

    /**
     * action ancestors
     *
     * @param \KBM\Genealogy\Domain\Model\Person $person
     * @return \Psr\Http\Message\ResponseInterface
     */
    public function ancestorsAction(\KBM\Genealogy\Domain\Model\Person $person): ResponseInterface
    {
        $privacyPolicy = $this->resolvePrivacyPolicy();
        $this->personRepository->setPrivacyPolicy($privacyPolicy);

        if (!$this->personRepository->isUidVisibleByCurrentPolicy((int)$person->getUid())) {
            return $this->redirect('list');
        }

        $aliveMaxAge = (int)$privacyPolicy['aliveMaxAge'];
        $lastModifiedDateFormat = $this->resolveLastModifiedDateFormat();
        $this->applyAliveMaxAgeToPeople([$person], $aliveMaxAge);
        $this->applyLastModifiedDateFormatToPeople([$person], $lastModifiedDateFormat);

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

        $ancestorsSortMode = $this->resolveAncestorsSortMode();
        $lineageRows = $this->lineageTraversalService->buildAncestorsInput((int)$person->getUid());
        $lineageRows = $this->sortLineageRows($lineageRows, 'ancestors', $ancestorsSortMode);
        $lineageList = $this->prepareLineageList($lineageRows, $aliveMaxAge, $lastModifiedDateFormat);

        $this->view->assignMultiple([
            'person' => $person,
            'lineageMode' => 'ancestors',
            'ancestorsSortMode' => $ancestorsSortMode,
            'lineageRows' => $lineageList,
            'destinationPage' => $destinationPage,
            'backPageUid' => $backPageUid,
            'backArguments' => $backArguments,
        ]);

        return $this->htmlResponse();
    }

    /**
     * Resolves a single related person uid from relation values that may be entity, ObjectStorage or iterable.
     */
    private function extractRelatedPersonUid(mixed $relation): int
    {
        if (is_object($relation) && method_exists($relation, 'getUid')) {
            return (int)$relation->getUid();
        }

        if ($relation instanceof \TYPO3\CMS\Extbase\Persistence\ObjectStorage || is_iterable($relation)) {
            foreach ($relation as $item) {
                if (is_object($item) && method_exists($item, 'getUid')) {
                    return (int)$item->getUid();
                }
            }
        }

        return 0;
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
     * Resolves alive age threshold from settings.
     */
    private function resolveAliveMaxAge(): int
    {
        $value = $this->resolveSettingValue('aliveMaxAge', 100);

        return max(1, (int)$value);
    }

    /**
     * Resolves effective privacy policy from extension settings.
     *
     * @return array{enabled:bool,deathAgo:int,birthAgo:int,aliveMaxAge:int}
     */
    private function resolvePrivacyPolicy(): array
    {
        $enabledRaw = $this->resolveSettingValue('privacyEnabled', $this->resolveSettingValue('privacy', 1));
        $deathAgoRaw = $this->resolveSettingValue('privacyDeathAgo', 10);
        $birthAgoRaw = $this->resolveSettingValue('privacyBirthAgo', 110);

        return [
            'enabled' => (int)$enabledRaw !== 0,
            'deathAgo' => max(0, (int)$deathAgoRaw),
            'birthAgo' => max(0, (int)$birthAgoRaw),
            'aliveMaxAge' => $this->resolveAliveMaxAge(),
        ];
    }

    /**
     * Resolves date format for displaying last modified values.
     */
    private function resolveLastModifiedDateFormat(): string
    {
        $value = trim((string)$this->resolveSettingValue('lastModifiedDateFormat', 'd.m.Y'));

        return $value === '' ? 'd.m.Y' : $value;
    }

    /**
     * Resolves configured progeny sort mode.
     */
    private function resolveProgenySortMode(): string
    {
        $value = trim((string)$this->resolveSettingValue('progenySortMode', 'families'));

        return in_array($value, ['families', 'generations'], true) ? $value : 'families';
    }

    /**
     * Resolves configured ancestors sort mode.
     */
    private function resolveAncestorsSortMode(): string
    {
        $value = trim((string)$this->resolveSettingValue('ancestorsSortMode', 'kekule'));

        return in_array($value, ['parents', 'generations', 'kekule'], true) ? $value : 'kekule';
    }

    /**
     * Applies runtime alive threshold to a person collection.
     *
     * @param iterable<int, \KBM\Genealogy\Domain\Model\Person> $people
     */
    private function applyAliveMaxAgeToPeople(iterable $people, int $aliveMaxAge): void
    {
        foreach ($people as $person) {
            if ($person instanceof \KBM\Genealogy\Domain\Model\Person) {
                $person->setAliveMaxAge($aliveMaxAge);
            }
        }
    }

    /**
     * Applies runtime last-modified date format to a person collection.
     *
     * @param iterable<int, \KBM\Genealogy\Domain\Model\Person> $people
     */
    private function applyLastModifiedDateFormatToPeople(iterable $people, string $dateFormat): void
    {
        $indexedPeople = [];
        foreach ($people as $person) {
            if ($person instanceof \KBM\Genealogy\Domain\Model\Person) {
                $indexedPeople[(int)$person->getUid()] = $person;
                $person->setLastModifiedDateFormat($dateFormat);
            }
        }

        if ($indexedPeople === []) {
            return;
        }

        $timestampsByUid = $this->personRepository->findTimestampsByUidList(array_keys($indexedPeople));
        foreach ($indexedPeople as $uid => $person) {
            $person->setRuntimeLastModifiedTimestamp((int)($timestampsByUid[$uid] ?? 0));
        }
    }

    /**
     * Resolves person entities for lineage rows and enriches them with runtime display settings.
     *
     * @param array<int, array<string, mixed>> $lineageRows
     * @return array<int, array<string, mixed>>
     */
    private function prepareLineageList(array $lineageRows, int $aliveMaxAge, string $lastModifiedDateFormat): array
    {
        $rowsWithoutRoot = array_values(array_filter(
            $lineageRows,
            static fn (array $row): bool => (int)($row['generation'] ?? 0) > 0
        ));

        $uids = array_values(array_unique(array_map(
            static fn (array $row): int => (int)($row['uid'] ?? 0),
            $rowsWithoutRoot
        )));
        $uids = array_values(array_filter($uids, static fn (int $uid): bool => $uid > 0));

        $peopleByUid = [];
        if ($uids !== []) {
            $people = $this->personRepository->findByUidListInOrder($uids);
            $this->applyAliveMaxAgeToPeople($people, $aliveMaxAge);
            $this->applyLastModifiedDateFormatToPeople($people, $lastModifiedDateFormat);

            foreach ($people as $entryPerson) {
                $peopleByUid[(int)$entryPerson->getUid()] = $entryPerson;
            }
        }

        $result = [];
        foreach ($rowsWithoutRoot as $row) {
            $uid = (int)($row['uid'] ?? 0);
            if (!isset($peopleByUid[$uid])) {
                $row['person'] = null;
                $row['isVisible'] = false;
                $result[] = $row;

                continue;
            }

            $row['person'] = $peopleByUid[$uid];
            $row['isVisible'] = true;
            $result[] = $row;
        }

        return $result;
    }

    /**
     * Applies legacy-like sort modes to lineage rows.
     *
     * @param array<int, array<string, mixed>> $lineageRows
     * @return array<int, array<string, mixed>>
     */
    private function sortLineageRows(array $lineageRows, string $lineageType, string $sortMode): array
    {
        if ($lineageRows === []) {
            return [];
        }

        if ($lineageType === 'progeny') {
            return $this->sortProgenyRows($lineageRows, $sortMode);
        }

        $lineageRows = $this->enrichAncestorNumbering($lineageRows);

        if ($sortMode === 'kekule') {
            usort(
                $lineageRows,
                static function (array $left, array $right): int {
                    $leftKekule = (int)($left['kekule'] ?? PHP_INT_MAX);
                    $rightKekule = (int)($right['kekule'] ?? PHP_INT_MAX);

                    if ($leftKekule !== $rightKekule) {
                        return $leftKekule <=> $rightKekule;
                    }

                    return (int)($left['uid'] ?? 0) <=> (int)($right['uid'] ?? 0);
                }
            );

            return $lineageRows;
        }

        if ($sortMode === 'generations') {
            return $this->sortAncestorsRowsByGeneration($lineageRows);
        }

        return $this->sortRowsByFamilyTree($lineageRows, true);
    }

    /**
     * Adds dotted ancestor enumeration (2, 3, 2.2, 2.3, ...) derived from kekule path.
     *
     * @param array<int, array<string, mixed>> $lineageRows
     * @return array<int, array<string, mixed>>
     */
    private function enrichAncestorNumbering(array $lineageRows): array
    {
        foreach ($lineageRows as $index => $row) {
            $lineageRows[$index]['ancestorNumber'] = $this->buildAncestorNumberFromKekule((int)($row['kekule'] ?? 0));
        }

        return $lineageRows;
    }

    /**
     * Converts kekule index to dotted ancestor numbering using 2/3 path segments.
     */
    private function buildAncestorNumberFromKekule(int $kekule): string
    {
        if ($kekule <= 1) {
            return '';
        }

        $bits = substr(decbin($kekule), 1);
        $segments = [];
        foreach (str_split($bits) as $bit) {
            $segments[] = $bit === '0' ? '2' : '3';
        }

        return implode('.', $segments);
    }

    /**
     * Sorts ancestor rows by generation and then by dotted ancestor enumeration.
     *
     * @param array<int, array<string, mixed>> $lineageRows
     * @return array<int, array<string, mixed>>
     */
    private function sortAncestorsRowsByGeneration(array $lineageRows): array
    {
        usort(
            $lineageRows,
            function (array $left, array $right): int {
                $generationDiff = (int)($left['generation'] ?? 0) <=> (int)($right['generation'] ?? 0);
                if ($generationDiff !== 0) {
                    return $generationDiff;
                }

                $numberDiff = $this->compareLineageNumber(
                    (string)($left['ancestorNumber'] ?? ''),
                    (string)($right['ancestorNumber'] ?? '')
                );
                if ($numberDiff !== 0) {
                    return $numberDiff;
                }

                return (int)($left['uid'] ?? 0) <=> (int)($right['uid'] ?? 0);
            }
        );

        return $lineageRows;
    }

    /**
     * Sorts progeny rows and enriches them with legacy-like lineage numbering.
     *
     * @param array<int, array<string, mixed>> $lineageRows
     * @return array<int, array<string, mixed>>
     */
    private function sortProgenyRows(array $lineageRows, string $sortMode): array
    {
        $indexedRows = [];
        $childrenByParentUid = [];
        $rootId = null;

        foreach ($lineageRows as $rowId => $row) {
            $row['__rowId'] = $rowId;
            $indexedRows[$rowId] = $row;

            $parentUid = $row['parentUid'] ?? null;
            if ($parentUid === null) {
                $rootId = $rowId;
                continue;
            }

            $childrenByParentUid[(int)$parentUid][] = $rowId;
        }

        foreach ($childrenByParentUid as &$childRowIds) {
            usort(
                $childRowIds,
                function (int $leftRowId, int $rightRowId) use ($indexedRows): int {
                    return $this->compareProgenySiblingRows($indexedRows[$leftRowId], $indexedRows[$rightRowId]);
                }
            );
        }
        unset($childRowIds);

        if ($rootId === null || !isset($indexedRows[$rootId])) {
            return $lineageRows;
        }

        $familyOrderedRows = [];
        $walk = function (int $rowId, string $lineageNumber) use (&$walk, &$familyOrderedRows, $indexedRows, $childrenByParentUid): void {
            $row = $indexedRows[$rowId];
            $row['lineageNumber'] = $lineageNumber;
            unset($row['__rowId']);
            $familyOrderedRows[] = $row;

            if (!empty($row['isDuplicate'])) {
                return;
            }

            $uid = (int)($row['uid'] ?? 0);
            foreach (($childrenByParentUid[$uid] ?? []) as $position => $childRowId) {
                $childLineageNumber = $lineageNumber === ''
                    ? (string)($position + 1)
                    : $lineageNumber . '.' . ($position + 1);
                $walk($childRowId, $childLineageNumber);
            }
        };

        $walk($rootId, '');

        if ($sortMode !== 'generations') {
            return $familyOrderedRows;
        }

        $rootRow = null;
        $rowsWithoutRoot = [];
        foreach ($familyOrderedRows as $row) {
            if ((int)($row['generation'] ?? 0) === 0) {
                $rootRow = $row;
                continue;
            }
            $rowsWithoutRoot[] = $row;
        }

        usort(
            $rowsWithoutRoot,
            function (array $left, array $right): int {
                $generationDiff = (int)($left['generation'] ?? 0) <=> (int)($right['generation'] ?? 0);
                if ($generationDiff !== 0) {
                    return $generationDiff;
                }

                $lineageCompare = $this->compareLineageNumber(
                    (string)($left['lineageNumber'] ?? ''),
                    (string)($right['lineageNumber'] ?? '')
                );
                if ($lineageCompare !== 0) {
                    return $lineageCompare;
                }

                return (int)($left['uid'] ?? 0) <=> (int)($right['uid'] ?? 0);
            }
        );

        if (is_array($rootRow)) {
            array_unshift($rowsWithoutRoot, $rootRow);
        }

        return $rowsWithoutRoot;
    }

    /**
     * Sorts progeny siblings for stable numbering and display order.
     */
    private function compareProgenySiblingRows(array $left, array $right): int
    {
        $leftBirthYear = (int)($left['birthYear'] ?? 0);
        $rightBirthYear = (int)($right['birthYear'] ?? 0);
        if ($leftBirthYear !== $rightBirthYear) {
            return $leftBirthYear <=> $rightBirthYear;
        }

        $leftUid = (int)($left['uid'] ?? 0);
        $rightUid = (int)($right['uid'] ?? 0);
        if ($leftUid !== $rightUid) {
            return $leftUid <=> $rightUid;
        }

        return (int)($left['__rowId'] ?? 0) <=> (int)($right['__rowId'] ?? 0);
    }

    /**
     * Compares dotted lineage numbers naturally (e.g. 1.2 < 1.10 < 2).
     */
    private function compareLineageNumber(string $left, string $right): int
    {
        if ($left === $right) {
            return 0;
        }

        $leftParts = array_map('intval', array_filter(explode('.', $left), static fn (string $part): bool => $part !== ''));
        $rightParts = array_map('intval', array_filter(explode('.', $right), static fn (string $part): bool => $part !== ''));

        $max = max(count($leftParts), count($rightParts));
        for ($index = 0; $index < $max; $index++) {
            $leftPart = $leftParts[$index] ?? null;
            $rightPart = $rightParts[$index] ?? null;

            if ($leftPart === null) {
                return -1;
            }
            if ($rightPart === null) {
                return 1;
            }
            if ($leftPart !== $rightPart) {
                return $leftPart <=> $rightPart;
            }
        }

        return 0;
    }

    /**
     * Sorts rows by generation and then stable person identifiers.
     *
     * @param array<int, array<string, mixed>> $lineageRows
     * @return array<int, array<string, mixed>>
     */
    private function sortRowsByGeneration(array $lineageRows): array
    {
        usort(
            $lineageRows,
            static function (array $left, array $right): int {
                $generationDiff = (int)($left['generation'] ?? 0) <=> (int)($right['generation'] ?? 0);
                if ($generationDiff !== 0) {
                    return $generationDiff;
                }

                $leftBirthYear = (int)($left['birthYear'] ?? 0);
                $rightBirthYear = (int)($right['birthYear'] ?? 0);
                if ($leftBirthYear !== $rightBirthYear) {
                    return $leftBirthYear <=> $rightBirthYear;
                }

                return (int)($left['uid'] ?? 0) <=> (int)($right['uid'] ?? 0);
            }
        );

        return $lineageRows;
    }

    /**
     * Sorts rows in family-preserving depth-first order.
     *
     * @param array<int, array<string, mixed>> $lineageRows
     * @return array<int, array<string, mixed>>
     */
    private function sortRowsByFamilyTree(array $lineageRows, bool $preferKekuleOrder): array
    {
        $rootRow = null;
        $childrenByParent = [];

        foreach ($lineageRows as $row) {
            $parentUid = $row['parentUid'] ?? null;
            if ($parentUid === null) {
                $rootRow = $row;
                continue;
            }

            $childrenByParent[(int)$parentUid][] = $row;
        }

        foreach ($childrenByParent as &$children) {
            usort(
                $children,
                static function (array $left, array $right) use ($preferKekuleOrder): int {
                    if ($preferKekuleOrder) {
                        $leftKekule = (int)($left['kekule'] ?? PHP_INT_MAX);
                        $rightKekule = (int)($right['kekule'] ?? PHP_INT_MAX);
                        if ($leftKekule !== $rightKekule) {
                            return $leftKekule <=> $rightKekule;
                        }
                    }

                    $leftBirthYear = (int)($left['birthYear'] ?? 0);
                    $rightBirthYear = (int)($right['birthYear'] ?? 0);
                    if ($leftBirthYear !== $rightBirthYear) {
                        return $leftBirthYear <=> $rightBirthYear;
                    }

                    return (int)($left['uid'] ?? 0) <=> (int)($right['uid'] ?? 0);
                }
            );
        }
        unset($children);

        $result = [];
        $walk = static function (array $row) use (&$walk, &$result, $childrenByParent): void {
            $result[] = $row;
            $uid = (int)($row['uid'] ?? 0);
            foreach (($childrenByParent[$uid] ?? []) as $childRow) {
                $walk($childRow);
            }
        };

        if (is_array($rootRow)) {
            $walk($rootRow);
        }

        return $result === [] ? $lineageRows : $result;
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
