<?php

declare(strict_types=1);

namespace KBM\Genealogy\ViewHelpers;

use TYPO3\CMS\Extbase\Persistence\Generic\LazyLoadingProxy;

/**
 * Properties of a person contain a record, a record that is not loaded yet, or a list with one record.
 */
trait FindsRecord
{
    private function findRecord(mixed $record): mixed
    {
        if ($record instanceof LazyLoadingProxy) {
            $record = $record->_loadRealInstance();
        }
        if (is_iterable($record)) {
            // The page shows only the first one, too.
            foreach ($record as $first) {
                return $first;
            }
        }

        return $record;
    }
}
