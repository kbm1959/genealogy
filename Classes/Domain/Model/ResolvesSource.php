<?php

declare(strict_types=1);

namespace KBM\Genealogy\Domain\Model;

use TYPO3\CMS\Extbase\Persistence\Generic\LazyLoadingProxy;

/**
 * Loads the source of a {@see ReferencedRecord}
 */
trait ResolvesSource
{
    private function resolveSource(mixed $source): ?Source
    {
        if ($source instanceof LazyLoadingProxy) {
            $source = $source->_loadRealInstance();
        }

        return $source instanceof Source ? $source : null;
    }
}
