<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use KBM\Genealogy\Domain\Repository\PersonRepository;

/**
 * Prepares deterministic lineage traversal inputs for ancestors and progeny.
 *
 * The service focuses on traversal metadata required by list rendering:
 * generation, parent linkage, kekulé index, and duplicate markers.
 */
final class LineageTraversalService
{
    public function __construct(
        private readonly PersonRepository $personRepository
    ) {
    }

    /**
     * Builds ancestor traversal input using father/mother references.
     *
     * @param int $rootUid Start person uid.
     * @param int $maxGenerations Maximum generations to traverse.
     * @return array<int, array{
     *   uid:int,
     *   generation:int,
     *   parentUid:?int,
     *   kekule:int,
     *   isDuplicate:bool,
     *   labelName:string,
     *   birthYear:int,
     *   father:int,
     *   mother:int
     * }>
     */
    public function buildAncestorsInput(int $rootUid, int $maxGenerations = 10): array
    {
        $queue = [[
            'uid' => $rootUid,
            'generation' => 0,
            'parentUid' => null,
            'kekule' => 1,
        ]];

        $visited = [];
        $nodes = [];

        while ($queue !== []) {
            $current = array_shift($queue);
            if (!is_array($current)) {
                continue;
            }

            $uid = (int)$current['uid'];
            $generation = (int)$current['generation'];
            $parentUid = $current['parentUid'] !== null ? (int)$current['parentUid'] : null;
            $kekule = (int)$current['kekule'];
            $isDuplicate = isset($visited[$uid]);

            $nodes[] = [
                'uid' => $uid,
                'generation' => $generation,
                'parentUid' => $parentUid,
                'kekule' => $kekule,
                'isDuplicate' => $isDuplicate,
            ];

            if ($isDuplicate || $generation >= $maxGenerations) {
                continue;
            }

            $visited[$uid] = true;
            $parents = $this->personRepository->findParentIds($uid);

            $fatherUid = $parents['father'];
            $motherUid = $parents['mother'];

            if ($fatherUid !== null) {
                $queue[] = [
                    'uid' => $fatherUid,
                    'generation' => $generation + 1,
                    'parentUid' => $uid,
                    'kekule' => $kekule * 2,
                ];
            }
            if ($motherUid !== null) {
                $queue[] = [
                    'uid' => $motherUid,
                    'generation' => $generation + 1,
                    'parentUid' => $uid,
                    'kekule' => ($kekule * 2) + 1,
                ];
            }
        }

        return $this->enrichWithIdentityData($nodes);
    }

    /**
     * Builds progeny traversal input based on descending child edges.
     *
     * @param int $rootUid Start person uid.
     * @param int $maxGenerations Maximum generations to traverse.
     * @return array<int, array{
     *   uid:int,
     *   generation:int,
     *   parentUid:?int,
     *   isDuplicate:bool,
     *   labelName:string,
     *   birthYear:int,
     *   father:int,
     *   mother:int
     * }>
     */
    public function buildProgenyInput(int $rootUid, int $maxGenerations = 10): array
    {
        $queue = [[
            'uid' => $rootUid,
            'generation' => 0,
            'parentUid' => null,
        ]];

        $visited = [];
        $nodes = [];

        while ($queue !== []) {
            $current = array_shift($queue);
            if (!is_array($current)) {
                continue;
            }

            $uid = (int)$current['uid'];
            $generation = (int)$current['generation'];
            $parentUid = $current['parentUid'] !== null ? (int)$current['parentUid'] : null;
            $isDuplicate = isset($visited[$uid]);

            $nodes[] = [
                'uid' => $uid,
                'generation' => $generation,
                'parentUid' => $parentUid,
                'isDuplicate' => $isDuplicate,
            ];

            if ($isDuplicate || $generation >= $maxGenerations) {
                continue;
            }

            $visited[$uid] = true;
            $children = $this->personRepository->findChildrenOfPerson($uid);

            usort(
                $children,
                static fn ($left, $right): int => $left->getUid() <=> $right->getUid()
            );

            foreach ($children as $child) {
                $queue[] = [
                    'uid' => (int)$child->getUid(),
                    'generation' => $generation + 1,
                    'parentUid' => $uid,
                ];
            }
        }

        return $this->enrichWithIdentityData($nodes);
    }

    /**
     * @param array<int, array{uid:int,generation:int,parentUid:?int,isDuplicate:bool,kekule?:int}> $nodes
     * @return array<int, array{
     *   uid:int,
     *   generation:int,
     *   parentUid:?int,
     *   isDuplicate:bool,
     *   kekule?:int,
     *   labelName:string,
     *   birthYear:int,
     *   father:int,
     *   mother:int
     * }>
     */
    private function enrichWithIdentityData(array $nodes): array
    {
        $uids = array_values(array_unique(array_map(static fn (array $node): int => (int)$node['uid'], $nodes)));
        $identityRows = $this->personRepository->findIdentityRowsByUidList($uids);

        $result = [];
        foreach ($nodes as $node) {
            $uid = (int)$node['uid'];
            $identity = $identityRows[$uid] ?? [
                'labelName' => '',
                'birthYear' => 0,
                'father' => 0,
                'mother' => 0,
            ];

            $result[] = array_merge($node, [
                'labelName' => (string)$identity['labelName'],
                'birthYear' => (int)$identity['birthYear'],
                'father' => (int)$identity['father'],
                'mother' => (int)$identity['mother'],
            ]);
        }

        return $result;
    }
}
