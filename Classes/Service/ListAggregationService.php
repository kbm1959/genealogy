<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use KBM\Genealogy\Domain\Repository\PersonRepository;

/**
 * Provides aggregated list topics for frontend list modes.
 *
 * This service is intentionally thin and delegates SQL details to
 * {@see PersonRepository}. It keeps controllers and templates independent from
 * low-level query specifics while exposing a stable runtime contract.
 */
final class ListAggregationService
{
    /**
     * @var list<string>
     */
    private const SUPPORTED_MODES = [
        'surnames',
        'givennames',
        'birthplaces',
        'livingplaces',
        'professions',
        'birthyears',
    ];

    public function __construct(
        private readonly PersonRepository $personRepository
    ) {
    }

    /**
     * Returns whether a display mode is supported by aggregation queries.
     *
     * @param string $displayMode Display mode from TypoScript/FlexForm settings.
     */
    public function isSupportedMode(string $displayMode): bool
    {
        return in_array($displayMode, self::SUPPORTED_MODES, true);
    }

    /**
     * Returns aggregated topic rows for a specific display mode.
     *
     * Topics with exactly one person contain the uid of this person. This is used to skip the intermediate
     * person list.
     *
     * @param string $displayMode Display mode from TypoScript/FlexForm settings.
     * @param array<int, int>|null $storagePageIds Optional storage pid restriction.
     * @return list<array{topicUid:int,topicLabel:string,name:string,comment:string,personCount:int,singlePersonUid:int}>
     */
    public function getTopicAggregates(string $displayMode, ?array $storagePageIds = null): array
    {
        return $this->personRepository->findTopicAggregates($displayMode, $storagePageIds);
    }

    /**
     * Returns a single topic row or null if the topic has no people.
     *
     * @param string $displayMode Display mode from TypoScript/FlexForm settings.
     * @param int $topicUid Topic uid in the selected display mode.
     * @param array<int, int>|null $storagePageIds Optional storage pid restriction.
     * @return array{topicUid:int,topicLabel:string,name:string,comment:string,personCount:int,singlePersonUid:int}|null
     */
    public function getTopicAggregate(string $displayMode, int $topicUid, ?array $storagePageIds = null): ?array
    {
        if ($topicUid <= 0) {
            return null;
        }

        return $this->personRepository->findTopicAggregates($displayMode, $storagePageIds, $topicUid)[0] ?? null;
    }
}
