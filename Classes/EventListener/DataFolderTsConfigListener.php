<?php

declare(strict_types=1);

namespace KBM\Genealogy\EventListener;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Exception\InvalidFieldNameException;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\TypoScript\IncludeTree\Event\ModifyLoadedPageTsConfigEvent;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Lets a folder with people keep all other genealogy records in a separate folder, the data folder. It is selected in
 * the page field "General Record Storage page" of the main folder and also applies to the subfolders.
 *
 * Page TSconfig added to these folders:
 * - tx_genealogy.mainFolder and tx_genealogy.dataFolder, see DataFolderFormDataProvider
 * - suggestions search people in the main folder and other records in the data folder
 * - new marriages and further relations of a person are stored in the data folder
 * - the list module offers new people only outside and other new records only inside of the data folder
 */
#[AsEventListener('genealogy/data-folder')]
final class DataFolderTsConfigListener
{
    public const FIELD = 'tx_genealogy_data_folder';
    public const PERSON_TABLE = 'tx_genealogy_domain_model_person';
    private const TABLE_PREFIX = 'tx_genealogy_domain_model_';

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    public function __invoke(ModifyLoadedPageTsConfigEvent $event): void
    {
        $rootLine = $event->getRootLine();
        krsort($rootLine);
        $pageUids = array_values(array_filter(array_map(static fn (array $page): int => (int)($page['uid'] ?? 0), $rootLine)));

        $folders = $this->findFolders($pageUids);
        if ($folders === null) {
            return;
        }
        [$mainFolder, $dataFolder] = $folders;

        $dataTables = array_values(array_filter(
            array_keys($GLOBALS['TCA']),
            static fn (string $table): bool => str_starts_with($table, self::TABLE_PREFIX) && $table !== self::PERSON_TABLE
        ));
        $deniedTables = in_array($dataFolder, $pageUids, true) ? [self::PERSON_TABLE] : $dataTables;

        $tsConfig = [
            'tx_genealogy.mainFolder = ' . $mainFolder,
            'tx_genealogy.dataFolder = ' . $dataFolder,
            'TCEFORM.suggest.' . self::PERSON_TABLE . '.pidList = ' . $mainFolder,
            'mod.web_list.deniedNewTables := addToList(' . implode(',', $deniedTables) . ')',
        ];
        foreach ($dataTables as $table) {
            $tsConfig[] = 'TCEFORM.suggest.' . $table . '.pidList = ' . $dataFolder;
            $tsConfig[] = 'TCAdefaults.' . $table . '.pid = ' . $dataFolder;
        }
        $settings = implode("\n", $tsConfig);
        // BackendUtility::getPagesTSconfig() caches by site, conditions and the TSconfig fields of the pages, but not by
        // TSconfig of events. Without a condition of its own, a folder could get the settings of another one.
        $event->addTsConfig('["' . md5($settings) . '" != ""]' . "\n" . $settings . "\n[global]");
    }

    /**
     * Returns the nearest page with a data folder and this folder.
     *
     * @param list<int> $pageUids The current page and its parents, beginning with the current page
     * @return array{int, int}|null
     */
    private function findFolders(array $pageUids): ?array
    {
        if ($pageUids === []) {
            return null;
        }

        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        try {
            $dataFolders = $queryBuilder
                ->select('uid', self::FIELD)
                ->from('pages')
                ->where($queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($pageUids, ArrayParameterType::INTEGER)))
                ->executeQuery()
                ->fetchAllKeyValue();
        } catch (InvalidFieldNameException) {
            // The database update for the new field was not executed yet, the backend has to work nevertheless.
            return null;
        }

        foreach ($pageUids as $pageUid) {
            $dataFolder = (int)($dataFolders[$pageUid] ?? 0);
            if ($dataFolder > 0 && $dataFolder !== $pageUid && BackendUtility::getRecord('pages', $dataFolder, 'uid') !== null) {
                return [$pageUid, $dataFolder];
            }
        }

        return null;
    }
}
