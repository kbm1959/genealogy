<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Repository\PersonRepository;

/**
 * Collects the ancestors and the progeny of a person generation by generation.
 *
 * The number of queries depends on the number of generations, not on the number of people.
 *
 * Each row of the result describes one position in the family tree. A person can have several positions,
 * for example if cousins married. All rows contain:
 * - uid, person, birthYear: the person, null and 0 if the person may not be shown
 * - isVisible: whether the person may be shown
 * - generation: distance to the root person, which is generation 0 and the first row
 * - parentUid: uid of the row above in the tree. For ancestors this is the child.
 * - isDuplicate: whether an earlier row already shows the same person
 */
final class LineageTraversalService
{
    private const MAX_GENERATIONS = 10;

    public function __construct(
        private readonly PersonRepository $personRepository
    ) {
    }

    /**
     * Collects all ancestors with their Kekulé number: 1 for the root person, father = 2n, mother = 2n + 1.
     *
     * Ancestors hidden by the privacy policy get a row without a person, and their parents are included.
     *
     * @return list<array{uid:int,person:?Person,birthYear:int,isVisible:bool,generation:int,parentUid:?int,isDuplicate:bool,kekule:int}>
     */
    public function findAncestors(Person $root, int $maxGenerations = self::MAX_GENERATIONS): array
    {
        $rows = [];
        $traversedUids = [];
        $nodes = [['uid' => (int)$root->getUid(), 'person' => $root, 'parentUid' => null, 'kekule' => 1]];

        for ($generation = 0; $nodes !== []; $generation++) {
            foreach ($nodes as $node) {
                $isDuplicate = isset($traversedUids[$node['uid']]);
                $rows[] = [...$this->buildRow($node, $generation, $isDuplicate), 'kekule' => $node['kekule']];

                if ($generation < $maxGenerations) {
                    $traversedUids[$node['uid']] = true;
                }
            }

            $nodes = $generation < $maxGenerations ? $this->findParentNodes($nodes) : [];
        }

        return $rows;
    }

    /**
     * Collects all descendants.
     *
     * People hidden by the privacy policy are left out together with their descendants. The descendants of
     * duplicates are not repeated.
     *
     * @return list<array{uid:int,person:?Person,birthYear:int,isVisible:bool,generation:int,parentUid:?int,isDuplicate:bool}>
     */
    public function findProgeny(Person $root, int $maxGenerations = self::MAX_GENERATIONS): array
    {
        $rows = [];
        $traversedUids = [];
        $nodes = [['uid' => (int)$root->getUid(), 'person' => $root, 'parentUid' => null]];

        for ($generation = 0; $nodes !== []; $generation++) {
            $parentUids = [];
            foreach ($nodes as $node) {
                $isDuplicate = isset($traversedUids[$node['uid']]);
                $rows[] = $this->buildRow($node, $generation, $isDuplicate);

                if (!$isDuplicate && $generation < $maxGenerations) {
                    $traversedUids[$node['uid']] = true;
                    $parentUids[] = $node['uid'];
                }
            }

            $nodes = $parentUids !== [] ? $this->findChildNodes($parentUids) : [];
        }

        return $rows;
    }

    /**
     * @param list<array{uid:int,person:?Person,parentUid:?int,kekule:int}> $nodes
     * @return list<array{uid:int,person:?Person,parentUid:int,kekule:int}> Father and mother of each node
     */
    private function findParentNodes(array $nodes): array
    {
        $parentUids = $this->personRepository->findParentUids(array_column($nodes, 'uid'));

        $parentNodes = [];
        foreach ($nodes as $node) {
            foreach (['father', 'mother'] as $index => $parent) {
                $uid = $parentUids[$node['uid']][$parent] ?? 0;
                if ($uid > 0) {
                    $parentNodes[] = [
                        'uid' => $uid,
                        'parentUid' => $node['uid'],
                        'kekule' => 2 * $node['kekule'] + $index,
                    ];
                }
            }
        }

        $people = $this->personRepository->findByUids(array_column($parentNodes, 'uid'));
        foreach ($parentNodes as $index => $node) {
            $parentNodes[$index]['person'] = $people[$node['uid']] ?? null;
        }

        return $parentNodes;
    }

    /**
     * @param list<int> $parentUids
     * @return list<array{uid:int,person:Person,parentUid:int}> Children in the order of the parents, then by uid
     */
    private function findChildNodes(array $parentUids): array
    {
        $parentUidsByChild = $this->personRepository->findChildrenWithParentUids($parentUids);
        $children = $this->personRepository->findByUids(array_keys($parentUidsByChild));
        ksort($children);

        $nodesByParent = [];
        foreach ($children as $childUid => $child) {
            if (!$this->personRepository->isVisible($child)) {
                continue;
            }
            foreach (array_unique($parentUidsByChild[$childUid]) as $parentUid) {
                $nodesByParent[$parentUid][] = ['uid' => $childUid, 'person' => $child, 'parentUid' => $parentUid];
            }
        }

        return array_merge(...array_map(static fn (int $parentUid): array => $nodesByParent[$parentUid] ?? [], $parentUids));
    }

    /**
     * @param array{uid:int,person:?Person,parentUid:?int} $node
     * @return array{uid:int,person:?Person,birthYear:int,isVisible:bool,generation:int,parentUid:?int,isDuplicate:bool}
     */
    private function buildRow(array $node, int $generation, bool $isDuplicate): array
    {
        $person = $node['person'];
        if ($person !== null && !$this->personRepository->isVisible($person)) {
            $person = null;
        }

        return [
            'uid' => $node['uid'],
            'person' => $person,
            'birthYear' => (int)$person?->getBirthYear(),
            'isVisible' => $person !== null,
            'generation' => $generation,
            'parentUid' => $node['parentUid'],
            'isDuplicate' => $isDuplicate,
        ];
    }
}
