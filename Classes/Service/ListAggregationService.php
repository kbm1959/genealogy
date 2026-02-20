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
     * Returns all supported aggregation modes.
     *
     * @return list<string>
     */
    public function getSupportedModes(): array
    {
        return self::SUPPORTED_MODES;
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
     * @param string $displayMode Display mode from TypoScript/FlexForm settings.
     * @return array<int, array{topicUid:int,topicLabel:string,personCount:int}>
     */
    public function getTopicAggregates(string $displayMode, ?array $storagePageIds = null): array
    {
        if (!$this->isSupportedMode($displayMode)) {
            return [];
        }

        return $this->personRepository->findTopicAggregates($displayMode, $storagePageIds);
    }

    /**
     * Resolves the single person uid for a topic/mode combination.
     *
     * This is used to skip the intermediate person list for topics with exactly
     * one matching person.
     *
     * @param string $displayMode Display mode from TypoScript/FlexForm settings.
     * @param int $topicUid Topic uid in the selected display mode.
     * @param array<int, int>|null $storagePageIds Optional storage pid restriction.
     */
    public function getSinglePersonUidForTopic(string $displayMode, int $topicUid, ?array $storagePageIds = null): int
    {
        if (!$this->isSupportedMode($displayMode) || $topicUid <= 0) {
            return 0;
        }

        $uids = $this->personRepository->findPersonUidsForListMode(
            $displayMode,
            $topicUid,
            '',
            1,
            0,
            $storagePageIds
        );

        return $uids[0] ?? 0;
    }
}
