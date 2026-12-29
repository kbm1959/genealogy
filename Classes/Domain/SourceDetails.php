<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain;

/**
 * Details for a single use of a source, for example the page or number in a church register
 *
 * Source details always belong to a person or a partnership, the owner: its uid is in the column "person" or "marriage".
 * They describe a source of one of these facts:
 * - a fact of the owner, for example "birth" in the column "fact"
 * - an event or a further name of the owner. Then its uid is in the column "event" or "furthername", and "fact" is empty.
 *
 * Every fact has a list of sources. It contains all sources of the details, see
 * {@see \KBM\Genealogy\Backend\SourceDetailsHook}.
 */
final class SourceDetails
{
    public const TABLE = 'tx_genealogy_domain_model_sourcedetail';
    /** Field of the owners with the source details */
    public const FIELD = 'source_details';
    /** Name at birth */
    public const NAME = 'name';
    /** Tables (without prefix) source details can belong to */
    public const OWNERS = ['person', 'marriage'];
    /** Tables (without prefix) of facts that are records of their own */
    public const CHILDREN = ['event', 'furthername'];

    /** Fields with the list of sources by table (without prefix) and fact */
    public const LISTS = [
        'person' => [
            self::NAME => 'birth_name_source',
            'birth' => 'birth_source',
            'baptism' => 'baptism_source',
            'death' => 'death_source',
            'burial' => 'burial_source',
        ],
        'marriage' => ['marriage' => 'marriage_source', 'divorce' => 'divorce_source'],
        'event' => ['' => 'event_source'],
        'furthername' => ['' => 'name_source'],
    ];

    /**
     * Reads lists of sources like "12,13" or "tx_genealogy_domain_model_source_12". An empty list can be stored as 0.
     *
     * @return list<int>
     */
    public static function parseUids(mixed $value): array
    {
        preg_match_all('/(\d+)\s*(?:,|$)/', (string)$value, $matches);

        return array_values(array_unique(array_filter(array_map(intval(...), $matches[1]))));
    }

    /**
     * Returns the table (without prefix) and uid of the record with the list of sources.
     *
     * @param array<string, mixed> $row Source details
     * @return array{string, int} An empty table if the details belong to nothing
     */
    public static function findRecord(array $row): array
    {
        foreach ([...self::CHILDREN, ...self::OWNERS] as $table) {
            if ((int)($row[$table] ?? 0) > 0) {
                return [$table, (int)$row[$table]];
            }
        }

        return ['', 0];
    }

    /**
     * Returns the value of the field "Belongs to" in the backend. It contains the fact and the source, for example "birth-12"
     * or "event_5-12".
     *
     * @param array<string, mixed> $row Source details
     */
    public static function buildChoice(array $row): string
    {
        [$table, $uid] = self::findRecord($row);
        $fact = in_array($table, self::CHILDREN, true) ? $table . '_' . $uid : (string)($row['fact'] ?? '');

        return $fact === '' ? '' : $fact . '-' . (int)($row['source'] ?? 0);
    }

    /**
     * @return array{fact:string, event:int, furthername:int, source:int}|null Null if the value is no choice
     */
    public static function parseChoice(string $choice): ?array
    {
        if (preg_match('/^(?:(event|furthername)_(\d+)|([a-z]+))-(\d+)$/', $choice, $matches) !== 1) {
            return null;
        }

        return [
            'fact' => $matches[3],
            'event' => $matches[1] === 'event' ? (int)$matches[2] : 0,
            'furthername' => $matches[1] === 'furthername' ? (int)$matches[2] : 0,
            'source' => (int)$matches[4],
        ];
    }
}
