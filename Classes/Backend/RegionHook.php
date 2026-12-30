<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use KBM\Genealogy\Editing\RelatedRecords;
use KBM\Genealogy\Service\CountryService;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Utility\BackendUtility;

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
        if ($table !== self::TABLE || (!isset($values['country']) && !isset($values['region']))) {
            return;
        }
        // Fields that are not in the data keep their value. In a new record they get the default value.
        $current = is_numeric($id) ? BackendUtility::getRecord($table, (int)$id, 'country,region') : [
            'country' => $GLOBALS['TCA'][$table]['columns']['country']['config']['default'] ?? 0,
            'region' => $GLOBALS['TCA'][$table]['columns']['region']['config']['default'] ?? 0,
        ];
        $region = (int)($values['region'] ?? $current['region'] ?? 0);
        if ($region > 0 && !$this->countryService->isRegionOf($region, (int)($values['country'] ?? $current['country'] ?? 0))) {
            $values['region'] = 0;
        }
    }
}
