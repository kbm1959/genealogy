<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

/**
 * Sorts and numbers the rows collected by {@see LineageTraversalService}.
 */
final class LineageSortingService
{
    /**
     * Numbers descendants like 1, 1.1, 1.2, 2 and sorts them.
     *
     * Sort modes:
     * - families: each person is followed by their own descendants
     * - generations: all children, then all grandchildren, ...
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function sortProgeny(array $rows, string $sortMode): array
    {
        $rowsByParent = $this->groupByParent(
            $rows,
            static fn (array $left, array $right): int => [$left['birthYear'], $left['uid']] <=> [$right['birthYear'], $right['uid']]
        );

        $sortedRows = $this->collectDescendants($rowsByParent, $rowsByParent[0][0]);
        if ($sortMode === 'generations') {
            // Sorting is stable, so each generation keeps the order of the families.
            usort($sortedRows, static fn (array $left, array $right): int => $left['generation'] <=> $right['generation']);
        }

        return $sortedRows;
    }

    /**
     * Numbers ancestors like 2, 2.2, 2.3, 3 (2 = father, 3 = mother) and sorts them.
     *
     * Sort modes:
     * - parents: each person is followed by their own ancestors
     * - kekule, generations: by Kekulé number. It increases with each generation, so both modes are the same.
     *
     * @param list<array<string, mixed>> $rows
     * @return list<array<string, mixed>>
     */
    public function sortAncestors(array $rows, string $sortMode): array
    {
        foreach ($rows as $index => $row) {
            $rows[$index]['ancestorNumber'] = $this->buildAncestorNumber($row['kekule']);
        }

        // As text, the numbers are in the order of the tree: 2, 2.2, 2.2.2, 2.3, 3
        usort($rows, $sortMode === 'parents'
            ? static fn (array $left, array $right): int => strcmp($left['ancestorNumber'], $right['ancestorNumber'])
            : static fn (array $left, array $right): int => $left['kekule'] <=> $right['kekule']);

        return $rows;
    }

    /**
     * Groups rows by the uid of their parent row and sorts each group. The root person is in group 0.
     *
     * @param list<array<string, mixed>> $rows
     * @return array<int, list<array<string, mixed>>>
     */
    private function groupByParent(array $rows, callable $compare): array
    {
        $rowsByParent = [];
        foreach ($rows as $row) {
            $rowsByParent[$row['parentUid'] ?? 0][] = $row;
        }
        foreach ($rowsByParent as $parentUid => $siblings) {
            usort($siblings, $compare);
            $rowsByParent[$parentUid] = $siblings;
        }

        return $rowsByParent;
    }

    /**
     * Returns a row followed by all of its descendants.
     *
     * @param array<int, list<array<string, mixed>>> $rowsByParent
     * @param array<string, mixed> $row
     * @return list<array<string, mixed>>
     */
    private function collectDescendants(array $rowsByParent, array $row, string $lineageNumber = ''): array
    {
        $row['lineageNumber'] = $lineageNumber;
        $rows = [$row];
        if (!$row['isDuplicate']) {
            foreach ($rowsByParent[$row['uid']] ?? [] as $index => $childRow) {
                $childNumber = ltrim($lineageNumber . '.' . ($index + 1), '.');
                $rows = array_merge($rows, $this->collectDescendants($rowsByParent, $childRow, $childNumber));
            }
        }

        return $rows;
    }

    /**
     * Converts a Kekulé number to the path of fathers (2) and mothers (3): 5 = 101 (binary) = 2.3
     */
    private function buildAncestorNumber(int $kekule): string
    {
        $path = substr(decbin($kekule), 1);

        return $path === '' ? '' : implode('.', str_split(strtr($path, '01', '23')));
    }
}
