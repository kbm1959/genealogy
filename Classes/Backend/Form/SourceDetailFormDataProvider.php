<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend\Form;

use KBM\Genealogy\Domain\SourceDetails;
use TYPO3\CMS\Backend\Form\FormDataProviderInterface;

/**
 * Source details: the field "Belongs to" selects a fact together with one of its sources
 *
 * {@see \KBM\Genealogy\Backend\SourceDetailsHook} splits the value when the form is saved.
 */
final class SourceDetailFormDataProvider implements FormDataProviderInterface
{
    public function addData(array $result): array
    {
        if ($result['tableName'] === SourceDetails::TABLE && $result['command'] === 'edit') {
            $result['databaseRow']['fact'] = SourceDetails::buildChoice($result['databaseRow']);
        }

        return $result;
    }
}
