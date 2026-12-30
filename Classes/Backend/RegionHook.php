<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use KBM\Genealogy\Editing\RelatedRecords;
use KBM\Genealogy\Service\CountryService;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Utility\MathUtility;

/**
 * Hook of DataHandler that empties the region of a place if it is not part of the country, for example after a change of the country
 */
#[Autoconfigure(public: true)]
final class RegionHook
{
    private const TABLE = RelatedRecords::TABLE_PREFIX . 'location';

    public function __construct(private readonly CountryService $countryService)
    {
    }

    /**
     * @param array<string, mixed> $values
     */
    public function processDatamap_preProcessFieldArray(array &$values, string $table, string|int $id): void
    {
        if ($table !== self::TABLE || !MathUtility::canBeInterpretedAsInteger($id) || (!isset($values['country']) && !isset($values['region']))) {
            return;
        }
        // Fields that are not in the data keep their value.
        if (!$this->isValid([...BackendUtility::getRecord($table, (int)$id, 'country,region') ?? [], ...$values])) {
            $values['region'] = 0;
        }
    }

    /**
     * New records contain the default values only at this point.
     *
     * @param array<string, mixed> $values
     */
    public function processDatamap_postProcessFieldArray(string $status, string $table, string|int $id, array &$values): void
    {
        if ($table === self::TABLE && $status === 'new' && !$this->isValid($values)) {
            $values['region'] = 0;
        }
    }

    /**
     * @param array<string, mixed> $values
     */
    private function isValid(array $values): bool
    {
        $region = (int)($values['region'] ?? 0);

        return $region === 0 || $this->countryService->isRegionOf($region, (int)($values['country'] ?? 0));
    }
}
