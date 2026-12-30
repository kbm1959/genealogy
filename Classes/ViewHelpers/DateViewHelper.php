<?php

declare(strict_types=1);

namespace KBM\Genealogy\ViewHelpers;

use KBM\Genealogy\Domain\DisplayDate;
use TYPO3Fluid\Fluid\Core\ViewHelper\AbstractViewHelper;

/**
 * Returns a date with an icon for its precision, exact dates have none. The icon of a period is between the two dates.
 *
 * Example: <gy:date date="{person.displayBirthDate}" />
 * Result: <span class="gy-date"><span class="gy-icon gy-precision gy-precision--before" role="img" ...></span> 1871</span>
 */
final class DateViewHelper extends AbstractViewHelper
{
    protected $escapeOutput = false;

    public function initializeArguments(): void
    {
        $this->registerArgument('date', DisplayDate::class, 'The date, nothing is returned without one');
    }

    public function render(): string
    {
        $date = $this->arguments['date'];
        if (!$date instanceof DisplayDate) {
            return '';
        }
        if ($date->precision === DisplayDate::EXACTLY) {
            return htmlspecialchars($date->first);
        }
        // Only a period can break into two lines, after the first date.
        $start = $date->second === '' ? '' : htmlspecialchars($date->first) . ' ';

        return $start . '<span class="gy-date">' . PrecisionIcon::render($date->precision) . ' '
            . htmlspecialchars($date->second === '' ? $date->first : $date->second) . '</span>';
    }
}
