<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use KBM\Genealogy\Domain\Model\FurtherRelation;
use KBM\Genealogy\Domain\Model\Marriage;
use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Repository\PersonRepository;

/**
 * Collects the relatives of a person for the detail view.
 *
 * People hidden by the privacy policy are part of the result, but marked with isVisible = false. Details of
 * their marriage or relation are left out.
 *
 * @phpstan-type Relative array{uid:int,person:Person,isVisible:bool}
 * @phpstan-type SpouseChildrenGroup array{spouse:?Relative,isMarried:bool,marriage:?Marriage,marriageName:string,children:list<Relative>}
 */
final class FamilyGraphService
{
    public function __construct(
        private readonly PersonRepository $personRepository
    ) {
    }

    /**
     * Builds the family of a person. "people" contains all relatives in the other parts of the result.
     *
     * @return array{
     *   people:array<int, Person>,
     *   spouseChildrenGroups:list<SpouseChildrenGroup>,
     *   father:?Relative,
     *   mother:?Relative,
     *   siblingsWithSelf:list<array{uid:int,person:Person,isVisible:bool,isSelf:bool}>,
     *   furtherRelations:list<array{uid:int,person:Person,isVisible:bool,comment:string}>
     * }
     */
    public function buildFamily(Person $person): array
    {
        $personUid = (int)$person->getUid();
        $parents = $this->personRepository->findParentUids([$personUid])[$personUid] ?? ['father' => 0, 'mother' => 0];
        $marriages = $this->personRepository->findMarriages($personUid);
        $furtherRelations = $this->personRepository->findFurtherRelations($personUid);

        // One query finds the children of the person and the children of both parents.
        $otherParentUids = [];
        $siblingUids = [];
        $parentUids = array_filter([$personUid, $parents['father'], $parents['mother']]);
        foreach ($this->personRepository->findChildrenWithParentUids($parentUids) as $uid => $parentsOfChild) {
            if ($parentsOfChild['father'] === $personUid) {
                $otherParentUids[$uid] = $parentsOfChild['mother'];
            } elseif ($parentsOfChild['mother'] === $personUid) {
                $otherParentUids[$uid] = $parentsOfChild['father'];
            }
            if ($uid !== $personUid && $this->isSibling($parents, $parentsOfChild)) {
                $siblingUids[] = $uid;
            }
        }

        $people = $this->personRepository->findByUids(array_values(array_filter([
            $parents['father'],
            $parents['mother'],
            ...array_keys($marriages),
            ...array_keys($otherParentUids),
            ...array_values($otherParentUids),
            ...$siblingUids,
            ...array_keys($furtherRelations),
        ])));

        return [
            'people' => $people,
            'spouseChildrenGroups' => $this->groupChildrenBySpouse($people, $marriages, $otherParentUids),
            'father' => $this->buildRelatives($people, [$parents['father']])[0] ?? null,
            'mother' => $this->buildRelatives($people, [$parents['mother']])[0] ?? null,
            'siblingsWithSelf' => $this->buildSiblingsWithSelf($person, $people, $siblingUids),
            'furtherRelations' => $this->buildFurtherRelations($people, $furtherRelations),
        ];
    }

    /**
     * Returns whether a child of the parents is a sibling, which means it has the same known parents.
     *
     * If only one parent of the person is known, all children of this parent are siblings.
     *
     * @param array{father:int,mother:int} $parents Parents of the person, 0 if unknown
     * @param array{father:int,mother:int} $parentsOfChild
     */
    private function isSibling(array $parents, array $parentsOfChild): bool
    {
        $isParentKnown = $parents['father'] > 0 || $parents['mother'] > 0;
        $isSameFather = $parents['father'] === 0 || $parents['father'] === $parentsOfChild['father'];
        $isSameMother = $parents['mother'] === 0 || $parents['mother'] === $parentsOfChild['mother'];

        return $isParentKnown && $isSameFather && $isSameMother;
    }

    /**
     * Groups children by their other parent. Children without a known other parent form the last group.
     *
     * Children are not listed if their other parent is known, but not linked as spouse of the person.
     *
     * @param array<int, Person> $people
     * @param array<int, Marriage> $marriages Marriages by uid of the spouse
     * @param array<int, int> $otherParentUids Uid of the other parent by uid of the child
     * @return list<SpouseChildrenGroup>
     */
    private function groupChildrenBySpouse(array $people, array $marriages, array $otherParentUids): array
    {
        $childUidsBySpouse = [];
        foreach ($otherParentUids as $childUid => $otherParentUid) {
            $childUidsBySpouse[isset($people[$otherParentUid]) ? $otherParentUid : 0][] = $childUid;
        }

        $groups = [];
        foreach ($this->buildRelatives($people, array_keys($marriages)) as $spouse) {
            $marriage = $marriages[$spouse['uid']];
            $groups[] = [
                'spouse' => $spouse,
                'isMarried' => (bool)$marriage->isMarried(),
                'marriage' => $spouse['isVisible'] ? $marriage : null,
                'marriageName' => $spouse['isVisible'] ? $marriage->getMarriageNameByGender($spouse['person']->getGender()) : '',
                'children' => $this->buildRelatives($people, $childUidsBySpouse[$spouse['uid']] ?? []),
            ];
        }

        $childrenWithoutOtherParent = $this->buildRelatives($people, $childUidsBySpouse[0] ?? []);
        if ($childrenWithoutOtherParent !== []) {
            $groups[] = [
                'spouse' => null,
                'isMarried' => false,
                'marriage' => null,
                'marriageName' => '',
                'children' => $childrenWithoutOtherParent,
            ];
        }

        return $groups;
    }

    /**
     * Returns the siblings together with the person, ordered by birth year and uid.
     *
     * @param array<int, Person> $people
     * @param list<int> $siblingUids
     * @return list<array{uid:int,person:Person,isVisible:bool,isSelf:bool}>
     */
    private function buildSiblingsWithSelf(Person $person, array $people, array $siblingUids): array
    {
        $siblings = [['uid' => (int)$person->getUid(), 'person' => $person, 'isVisible' => true, 'isSelf' => true]];
        foreach ($this->buildRelatives($people, $siblingUids) as $sibling) {
            $siblings[] = [...$sibling, 'isSelf' => false];
        }

        usort(
            $siblings,
            static fn (array $left, array $right): int => [(int)$left['person']->getBirthYear(), $left['uid']]
                <=> [(int)$right['person']->getBirthYear(), $right['uid']]
        );

        return $siblings;
    }

    /**
     * Returns the people of further relations with the kind of relation, e.g. "foster father".
     *
     * @param array<int, Person> $people
     * @param array<int, FurtherRelation> $furtherRelations Relations by uid of the related person
     * @return list<array{uid:int,person:Person,isVisible:bool,comment:string}>
     */
    private function buildFurtherRelations(array $people, array $furtherRelations): array
    {
        $relatives = [];
        foreach ($this->buildRelatives($people, array_keys($furtherRelations)) as $relative) {
            $comment = $relative['isVisible'] ? trim((string)$furtherRelations[$relative['uid']]->getRComment()) : '';
            $relatives[] = [...$relative, 'comment' => $comment];
        }

        return $relatives;
    }

    /**
     * Returns template data for the given uids. People that could not be loaded are left out.
     *
     * @param array<int, Person> $people
     * @param list<int> $uids
     * @return list<Relative>
     */
    private function buildRelatives(array $people, array $uids): array
    {
        $relatives = [];
        foreach ($uids as $uid) {
            if (isset($people[$uid])) {
                $relatives[] = [
                    'uid' => $uid,
                    'person' => $people[$uid],
                    'isVisible' => $this->personRepository->isVisible($people[$uid]),
                ];
            }
        }

        return $relatives;
    }
}
