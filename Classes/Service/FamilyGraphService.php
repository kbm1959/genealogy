<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Repository\PersonRepository;

/**
 * Builds a family graph DTO for frontend person detail rendering.
 */
final class FamilyGraphService
{
    public function __construct(
        private readonly PersonRepository $personRepository
    ) {
    }

    /**
     * Builds graph data around a root person entity.
     *
     * @param Person $person Root person.
     * @return array{
     *   person:Person,
     *   parents:array{father:?Person,mother:?Person},
     *   spouses:array<int, Person>,
     *   children:array<int, Person>,
     *   siblings:array<int, Person>,
     *   relations:array<int, Person>
     * }
     */
    public function buildGraphForPerson(Person $person): array
    {
        return $this->buildGraphForPersonUid((int)$person->getUid(), $person);
    }

    /**
     * Builds graph data around a root person uid.
     *
     * @param int $personUid Root person uid.
     * @param Person|null $rootPerson Optional preloaded root person.
     * @return array{
     *   person:?Person,
     *   parents:array{father:?Person,mother:?Person},
     *   spouses:array<int, Person>,
     *   children:array<int, Person>,
     *   siblings:array<int, Person>,
     *   relations:array<int, Person>
     * }
     */
    public function buildGraphForPersonUid(int $personUid, ?Person $rootPerson = null): array
    {
        $rootPerson ??= $this->personRepository->findByUid($personUid);

        $parentIds = $this->personRepository->findParentIds($personUid);
        $spouseIds = $this->personRepository->findSpouseIds($personUid);
        $relationIds = $this->personRepository->findFurtherRelationIds($personUid);

        $parentsAndRelatedIds = array_filter([
            $parentIds['father'] ?? null,
            $parentIds['mother'] ?? null,
            ...$spouseIds,
            ...$relationIds,
        ]);

        $relatedPeople = $this->personRepository->findByUidList(array_map('intval', $parentsAndRelatedIds));
        $peopleByUid = $this->indexByUid($relatedPeople);

        return [
            'person' => $rootPerson,
            'parents' => [
                'father' => isset($parentIds['father']) && $parentIds['father'] !== null
                    ? ($peopleByUid[$parentIds['father']] ?? null)
                    : null,
                'mother' => isset($parentIds['mother']) && $parentIds['mother'] !== null
                    ? ($peopleByUid[$parentIds['mother']] ?? null)
                    : null,
            ],
            'spouses' => $this->mapByUidOrder($spouseIds, $peopleByUid),
            'children' => $this->personRepository->findChildrenOfPerson($personUid),
            'siblings' => $this->personRepository->findSiblingsOfPerson($personUid),
            'relations' => $this->mapByUidOrder($relationIds, $peopleByUid),
        ];
    }

    /**
     * @param array<int, Person> $people
     * @return array<int, Person>
     */
    private function indexByUid(array $people): array
    {
        $indexed = [];
        foreach ($people as $person) {
            $indexed[(int)$person->getUid()] = $person;
        }

        return $indexed;
    }

    /**
     * @param array<int, int> $uids
     * @param array<int, Person> $peopleByUid
     * @return array<int, Person>
     */
    private function mapByUidOrder(array $uids, array $peopleByUid): array
    {
        $result = [];
        foreach ($uids as $uid) {
            if (isset($peopleByUid[$uid])) {
                $result[] = $peopleByUid[$uid];
            }
        }

        return $result;
    }
}
