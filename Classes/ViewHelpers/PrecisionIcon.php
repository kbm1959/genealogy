<?php

declare(strict_types=1);

namespace KBM\Genealogy\ViewHelpers;

use TYPO3\CMS\Extbase\Utility\LocalizationUtility;

/**
 * Icon for the precision of a date. Its meaning appears when the mouse is over it, and screen readers read it.
 */
final class PrecisionIcon
{
    public static function render(string $precision): string
    {
        $label = htmlspecialchars(self::getLabel($precision));

        return '<span class="gy-icon gy-precision gy-precision--' . $precision . '" role="img" title="' . $label . '" aria-label="' . $label . '"></span>';
    }

    public static function getLabel(string $precision): string
    {
        return LocalizationUtility::translate('tx_genealogy.precision.' . $precision, 'Genealogy') ?? $precision;
    }
}
