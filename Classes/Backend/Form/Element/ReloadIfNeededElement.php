<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form\Element;

use KBM\Genealogy\Backend\Form\ReloadIfNeeded;
use KBM\Genealogy\Service\CountryService;
use TYPO3\CMS\Backend\Form\Behavior\ReloadOnFieldChange;
use TYPO3\CMS\Backend\Form\Element\SelectSingleElement;
use TYPO3\CMS\Core\Page\JavaScriptModuleInstruction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Select box with "onChange => reload" that only reloads the form if this changes the other fields
 */
final class ReloadIfNeededElement extends SelectSingleElement
{
    /** Option in the TCA: a list of the values with additional fields, or {@see self::REGIONS} */
    public const OPTION = 'genealogyReloadFor';
    /** The select box contains countries. The form only changes if one of them has regions. */
    public const REGIONS = 'regions';

    public function render(): array
    {
        $reload = $this->data['parameterArray']['fieldChangeFunc']['record_type_changed'] ?? null;
        if (!$reload instanceof ReloadOnFieldChange) {
            return parent::render();
        }

        $value = $this->data['parameterArray']['itemFormElValue'] ?? '';
        $this->data['parameterArray']['fieldChangeFunc']['record_type_changed'] = new ReloadIfNeeded(
            $reload,
            (string)$this->data['parameterArray']['itemFormElName'],
            (string)(is_array($value) ? $value[0] ?? '' : $value),
            $this->findVariants($this->data['parameterArray']['fieldConf']['config'][self::OPTION])
        );
        $resultArray = parent::render();
        $resultArray['javaScriptModules'][] = JavaScriptModuleInstruction::create('@kbm/genealogy/reload.js');

        return $resultArray;
    }

    /**
     * @param list<int|string>|string $option
     * @return array<int|string, string>
     */
    private function findVariants(array|string $option): array
    {
        if ($option !== self::REGIONS) {
            return array_fill_keys((array)$option, 'more');
        }

        $countryService = GeneralUtility::makeInstance(CountryService::class);
        $numbers = array_column($countryService->getRegions(), 'country', 'country');

        return array_map(strval(...), array_filter(
            array_map(static fn (array $country): int => $country['number'], $countryService->getCountries()),
            static fn (int $number): bool => isset($numbers[$number])
        ));
    }
}
