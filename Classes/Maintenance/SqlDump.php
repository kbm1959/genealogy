<?php

declare(strict_types=1);

namespace KBM\Genealogy\Maintenance;

use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use TYPO3\CMS\Core\Database\Connection;

/**
 * Writes tables and rows of a MySQL or MariaDB database as SQL statements to a compressed file
 *
 * Only PHP is needed, because many servers have no mysqldump or do not allow PHP to start it.
 */
final class SqlDump
{
    private const ROWS_PER_QUERY = 500;
    /** Must be smaller than max_allowed_packet of the database server */
    private const MAX_STATEMENT_LENGTH = 500000;
    private const BINARY_TYPES = '/^(tiny|medium|long)?blob|^(var)?binary|^bit/';

    /** @var resource */
    private $file;

    public function __construct(private readonly Connection $connection, string $path)
    {
        if (!$connection->getDatabasePlatform() instanceof AbstractMySQLPlatform) {
            throw new \RuntimeException('Backups are only possible for MySQL and MariaDB.', 1798750001);
        }
        // Nobody else may read the file, not even while it is written.
        $umask = umask(0177);
        $file = gzopen($path, 'wb6');
        umask($umask);
        if ($file === false) {
            throw new \RuntimeException('The backup file can not be created.', 1798750002);
        }
        $this->file = $file;
        $this->write('SET NAMES ' . $connection->fetchOne('SELECT @@character_set_connection') . ";\n"
            . "SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\nSET FOREIGN_KEY_CHECKS = 0;\n");
    }

    public function close(): void
    {
        if (!gzclose($this->file)) {
            throw new \RuntimeException('The backup file can not be written.', 1798750003);
        }
    }

    public function write(string $sql): void
    {
        if (gzwrite($this->file, $sql) !== strlen($sql)) {
            throw new \RuntimeException('The backup file can not be written. Is the disk full?', 1798750004);
        }
    }

    public function writeStructure(string $table): void
    {
        $name = $this->connection->quoteIdentifier($table);
        $statement = $this->connection->executeQuery('SHOW CREATE TABLE ' . $name)->fetchNumeric()[1];
        $this->write("\nDROP TABLE IF EXISTS " . $name . ";\n" . $statement . ";\n");
    }

    /**
     * @param string $command INSERT, INSERT IGNORE or REPLACE
     * @param string $condition Part of the SQL statement, must not contain user input
     * @param string|null $secretColumns Regular expression, these columns are saved without their values
     */
    public function writeRows(string $table, string $command = 'INSERT', string $condition = '1 = 1', ?string $secretColumns = null): void
    {
        $name = $this->connection->quoteIdentifier($table);
        $keys = $names = $isBinary = $empty = [];
        foreach ($this->connection->executeQuery('SHOW COLUMNS FROM ' . $name)->iterateAssociative() as $column) {
            if (str_contains(strtoupper($column['Extra']), 'GENERATED')) {
                continue;
            }
            $names[$column['Field']] = $this->connection->quoteIdentifier($column['Field']);
            $isBinary[$column['Field']] = preg_match(self::BINARY_TYPES, $column['Type']) === 1;
            if ($secretColumns !== null && preg_match($secretColumns, $column['Field']) === 1) {
                $empty[$column['Field']] = $column['Null'] === 'YES' ? null : '';
            }
            if ($column['Key'] === 'PRI') {
                $keys[] = $column['Field'];
            }
        }
        $fields = implode(', ', $names);
        $start = $command . ' INTO ' . $name . ' (' . $fields . ") VALUES\n";
        $order = $keys === [] ? '' : ' ORDER BY ' . implode(', ', array_map($this->connection->quoteIdentifier(...), $keys));
        $hasUid = $keys === ['uid'];

        $statement = '';
        $offset = 0;
        $lastUid = null;
        do {
            // The uid is much faster than an offset for big tables.
            $next = $hasUid && $lastUid !== null ? ' AND uid > ' . $lastUid : '';
            $rows = $this->connection->executeQuery(sprintf(
                'SELECT %s FROM %s WHERE (%s)%s%s LIMIT %d OFFSET %d',
                $fields,
                $name,
                $condition,
                $next,
                $order,
                self::ROWS_PER_QUERY,
                $hasUid ? 0 : $offset
            ))->fetchAllAssociative();
            foreach ($rows as $row) {
                $values = [];
                foreach ([...$row, ...$empty] as $field => $value) {
                    $values[] = $this->formatValue($value, $isBinary[$field]);
                }
                $line = '(' . implode(',', $values) . ')';
                if ($statement !== '' && strlen($statement) + strlen($line) > self::MAX_STATEMENT_LENGTH) {
                    $this->write($statement . ";\n");
                    $statement = '';
                }
                $statement .= ($statement === '' ? $start : ",\n") . $line;
            }
            $offset += self::ROWS_PER_QUERY;
            $lastUid = $hasUid && $rows !== [] ? (int)$rows[array_key_last($rows)]['uid'] : null;
        } while (count($rows) === self::ROWS_PER_QUERY);
        if ($statement !== '') {
            $this->write($statement . ";\n");
        }
    }

    private function formatValue(mixed $value, bool $isBinary): string
    {
        return match (true) {
            $value === null => 'NULL',
            is_int($value) => (string)$value,
            // Not as string, because that could round the number.
            is_float($value) => var_export($value, true),
            $isBinary => $value === '' ? "''" : '0x' . bin2hex((string)$value),
            default => $this->connection->quote((string)$value),
        };
    }
}
