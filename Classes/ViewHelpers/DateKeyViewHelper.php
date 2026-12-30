<?php

declare(strict_types=1);

namespace KBM\Genealogy\ViewHelpers;

use KBM\Genealogy\Domain\DisplayDate;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Returns the meaning of the icons for the precision of dates, because phones have no mouse to point at an icon.
 *
 * The stylesheet only shows it on phones and in print, and only the icons the page contains.
 */
final class DateKeyViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;

    public function render(): string
    {
        $entries = array_map(
            static fn (string $precision): string => '<span class="gy-date-key__' . $precision . '"><span class="gy-icon gy-precision gy-precision--' . $precision . '"></span> '
                . htmlspecialchars(PrecisionIcon::getLabel($precision)) . '</span>',
            DisplayDate::getPrecisionsWithIcon()
        );

        // Screen readers already read the meaning at each date.
        return '<p class="gy-date-key" aria-hidden="true">' . implode(' ', $entries) . '</p>';
    }
}
