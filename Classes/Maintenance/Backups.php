<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Backups of the complete database or of a family tree
 *
 * They are stored in the folder "var" of TYPO3, because the web server must not deliver them.
 *
 * @phpstan-type Backup array{name:string, tree:int, title:string, time:int, size:int}
 */
final class Backups
{
    public const FOLDER = 'genealogy_backups';
    private const FILE_NAME = '/^(?:database|tree-(\d+)-([a-z0-9-]*))_(\d{8}-\d{6})(?:-[0-9a-f]{16})?\.sql\.gz$/D';
    /** Second factors and codes to reset a password. Passwords are saved, because they are only stored encrypted. */
    private const SECRET_COLUMNS = '/^(mfa.*|password_reset_token|felogin_forgothash)$/i';
    private const DATE_FORMAT = 'Ymd-His';
    /** Only the structure of these tables is saved. Sessions would allow others to take over a login. */
    private const VOLATILE_TABLES = '/^(cache_.*|[bf]e_sessions)$/';
    private const FILE_TABLE = OrphanFinder::FILE_TABLE;
    private const PROPOSAL_TABLE = 'tx_genealogy_changerequest';

    public function __construct(
        private readonly ConnectionPool $connectionPool,
        private readonly RecordRelations $relations
    ) {
    }

    /**
     * @return list<Backup> The newest one comes first. Tree 0 is the complete database.
     */
    public function findAll(): array
    {
        $backups = [];
        foreach (is_dir($this->getPath()) ? scandir($this->getPath()) ?: [] : [] as $name) {
            if (preg_match(self::FILE_NAME, $name, $matches) === 1) {
                $backups[] = [
                    'name' => $name,
                    'tree' => (int)$matches[1],
                    'title' => $matches[2],
                    'time' => (int)\DateTimeImmutable::createFromFormat(self::DATE_FORMAT, $matches[3])->getTimestamp(),
                    'size' => (int)filesize($this->getPath() . $name),
                ];
            }
        }
        usort($backups, static fn (array $left, array $right): int => $right['time'] <=> $left['time']);

        return $backups;
    }

    /**
     * Returns the newest backup that contains this family tree.
     *
     * @return Backup|null
     */
    public function findLatest(FamilyTree $tree): ?array
    {
        foreach ($this->findAll() as $backup) {
            if (in_array($backup['tree'], [0, $tree->uid], true)) {
                return $backup;
            }
        }

        return null;
    }

    /**
     * @return string|null Absolute path, null if there is no such backup
     */
    public function findFile(string $name): ?string
    {
        return in_array($name, array_column($this->findAll(), 'name'), true) ? $this->getPath() . $name : null;
    }

    public function delete(string $name): bool
    {
        $file = $this->findFile($name);

        return $file !== null && unlink($file);
    }

    /**
     * @param FamilyTree|null $tree Null for the complete database
     * @return string Name of the file
     */
    public function create(?FamilyTree $tree): string
    {
        GeneralUtility::mkdir_deep($this->getPath());
        // Only the user of the web server may read the backups. This fails if the folder belongs to someone else.
        @chmod($this->getPath(), 0700);
        $scope = 'database';
        if ($tree !== null) {
            $title = \Transliterator::create('Any-Latin; de-ASCII; Latin-ASCII; Lower()')?->transliterate($tree->title);
            $scope = 'tree-' . $tree->uid . '-' . substr(trim((string)preg_replace('/[^a-z0-9]+/', '-', (string)$title), '-'), 0, 50);
        }
        // The random part keeps others from guessing the name, if the folder is not protected against web access.
        $name = sprintf('%s_%s-%s.sql.gz', $scope, date(self::DATE_FORMAT), bin2hex(random_bytes(8)));
        // An incomplete file must not look like a backup.
        $temporaryPath = $this->getPath() . $name . '.part';
        $connection = $this->connectionPool->getConnectionForTable(RecordRelations::PERSON);
        try {
            $dump = new SqlDump($connection, $temporaryPath);
            // All tables are read in the state of the same moment.
            $connection->transactional(fn () => $tree === null ? $this->writeDatabase($dump, $connection) : $this->writeTree($dump, $tree));
            $dump->close();
            if (!rename($temporaryPath, $this->getPath() . $name)) {
                throw new \RuntimeException('The backup file can not be renamed.', 1798750005);
            }
        } catch (\Throwable $exception) {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
            throw $exception;
        }

        return $name;
    }

    private function writeDatabase(SqlDump $dump, Connection $connection): void
    {
        $dump->write("-- Complete database. Caches, logins and second factors are empty.\n");
        $tables = $connection->executeQuery("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchFirstColumn();
        foreach ($tables as $table) {
            $dump->writeStructure($table);
            if (preg_match(self::VOLATILE_TABLES, $table) !== 1) {
                $dump->writeRows($table, secretColumns: in_array($table, ['be_users', 'fe_users'], true) ? self::SECRET_COLUMNS : null);
            }
        }
    }

    /**
     * Restoring the file replaces the family tree, so records created after the backup disappear.
     */
    private function writeTree(SqlDump $dump, FamilyTree $tree): void
    {
        $inFolders = 'pid IN (' . implode(',', $tree->folders) . ')';
        $people = 'SELECT uid FROM ' . RecordRelations::PERSON . ' WHERE ' . $inFolders;
        $fileLinks = "tablenames = '" . RecordRelations::PERSON . "' AND uid_foreign IN (" . $people . ')';
        // The additional level is necessary, because MySQL can not delete from a table it reads directly.
        $posters = "tablenames = '" . self::FILE_TABLE . "' AND uid_foreign IN (SELECT uid FROM (SELECT uid FROM " . self::FILE_TABLE . ' WHERE ' . $fileLinks . ') AS links)';
        $files = 'SELECT uid_local FROM ' . self::FILE_TABLE . ' WHERE (' . $fileLinks . ') OR (' . $posters . ')';
        $mmTables = array_values(array_unique(array_filter(array_column($this->relations->getRelations(), 'mm'))));
        $tables = [...$this->relations->getTables(), self::PROPOSAL_TABLE];

        $dump->write('-- Family tree in the folders ' . implode(', ', $tree->folders) . ". Files are not included.\nSTART TRANSACTION;\n");
        $dump->write('DELETE FROM ' . self::FILE_TABLE . ' WHERE ' . $posters . ";\n");
        $dump->write('DELETE FROM ' . self::FILE_TABLE . ' WHERE ' . $fileLinks . ";\n");
        foreach ($mmTables as $table) {
            $dump->write('DELETE FROM ' . $table . ' WHERE uid_local IN (' . $people . ");\n");
        }
        foreach ($tables as $table) {
            $dump->write('DELETE FROM ' . $table . ' WHERE ' . $inFolders . ";\n");
        }

        $dump->writeRows('pages', 'REPLACE', 'uid IN (' . implode(',', $tree->folders) . ')');
        foreach ($tables as $table) {
            $dump->writeRows($table, 'REPLACE', $inFolders);
        }
        foreach ($mmTables as $table) {
            $dump->writeRows($table, 'REPLACE', 'uid_local IN (' . $people . ')');
        }
        $dump->writeRows(self::FILE_TABLE, 'REPLACE', '(' . $fileLinks . ') OR (' . $posters . ')');
        $dump->writeRows('sys_file', 'INSERT IGNORE', 'uid IN (' . $files . ')');
        $dump->writeRows('sys_file_metadata', 'REPLACE', 'file IN (' . $files . ')');
        // Records of other folders are only needed if they are missing.
        foreach ($this->findOutsideRecords($tree) as $table => $uids) {
            $dump->writeRows($table, 'INSERT IGNORE', 'uid IN (' . implode(',', $uids) . ') AND NOT ' . $inFolders);
        }
        $dump->write("COMMIT;\n");
    }

    /**
     * @return array<string, list<int>> Uids of the records used by the family tree, except people of other family trees
     */
    private function findOutsideRecords(FamilyTree $tree): array
    {
        $folders = array_flip($tree->folders);
        $uids = [];
        foreach ($this->relations->findReferences(true) as $reference) {
            if (isset($folders[$reference['pid']]) && $reference['target'] !== RecordRelations::PERSON) {
                $uids[$reference['target']][$reference['targetUid']] = $reference['targetUid'];
            }
        }

        return array_map(array_values(...), $uids);
    }

    private function getPath(): string
    {
        return Environment::getVarPath() . '/' . self::FOLDER . '/';
    }
}
