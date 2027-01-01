<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use Doctrine\DBAL\Exception as DatabaseException;
use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;

/**
 * Icons of the main folder and the data folder of a family tree, for example in the page tree
 *
 * All folders are read at once, because TYPO3 asks for every single page. The service exists once per request.
 */
#[Autoconfigure(public: true)]
final class FolderIcon
{
    private const TREE = 'gy-folder-tree-icon';
    private const DATA = 'gy-folder-data-icon';

    /** @var array<int, string>|null Icons by uid of the page */
    private ?array $icons = null;

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    /**
     * @param array{row: array<string, mixed>} $parameters
     * @return string Empty for all other pages, which keep their icon
     */
    public function getIdentifier(array $parameters): string
    {
        $row = $parameters['row'];
        // The values of a form can be lists.
        $type = is_array($row['doktype'] ?? null) ? reset($row['doktype']) : $row['doktype'] ?? 0;
        if ((int)$type !== PageRepository::DOKTYPE_SYSFOLDER) {
            return '';
        }
        $this->icons ??= $this->findIcons();

        return $this->icons[(int)($row['uid'] ?? 0)] ?? '';
    }

    /**
     * @return array<int, string>
     */
    private function findIcons(): array
    {
        $trees = $dataFolders = [];
        try {
            $connection = $this->connectionPool->getConnectionForTable('pages');
            $rows = $connection->select(['uid', DataFolderTsConfigListener::FIELD], 'pages', ['deleted' => 0, 'doktype' => PageRepository::DOKTYPE_SYSFOLDER]);
            foreach ($rows->fetchAllKeyValue() as $uid => $dataFolder) {
                if ((int)$dataFolder > 0) {
                    $trees[(int)$uid] = self::TREE;
                    $dataFolders[(int)$dataFolder] = self::DATA;
                }
            }
            // The data folder is optional.
            $withPeople = $connection->select(['pid'], DataFolderTsConfigListener::PERSON_TABLE, ['deleted' => 0], ['pid'])->fetchFirstColumn();
        } catch (DatabaseException) {
            // The new tables and fields do not exist yet, the backend has to work nevertheless.
            return [];
        }

        return $trees + $dataFolders + array_fill_keys(array_map(intval(...), $withPeople), self::TREE);
    }
}
