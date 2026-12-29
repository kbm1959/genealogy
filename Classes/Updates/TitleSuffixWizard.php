<?php

declare(strict_types=1);

namespace KBM\Genealogy\Updates;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Install\Updates\UpgradeWizardInterface;

/**
 * Moves the former titles behind the name to the name additions
 *
 * The tables of these titles are not part of the extension any more, but they are still in the database until somebody
 * removes them with "Analyze Database Structure". The wizard has to run before.
 */
final class TitleSuffixWizard implements UpgradeWizardInterface
{
    private const OLD_TABLE = 'tx_genealogy_domain_model_titlesuffixes';
    private const OLD_LINKS = 'tx_genealogy_person_titlesuffixes_mm';
    private const NEW_TABLE = 'tx_genealogy_domain_model_namesuffixes';
    private const NEW_LINKS = 'tx_genealogy_person_namesuffixes_mm';
    private const PERSON_TABLE = 'tx_genealogy_domain_model_person';

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    public function getTitle(): string
    {
        return 'Genealogy: merge the titles behind the name with the name additions';
    }

    public function getDescription(): string
    {
        return 'People had titles behind the name and name additions. Both are name additions now. '
            . 'Run this wizard before you remove the old tables with "Analyze Database Structure".';
    }

    public function updateNecessary(): bool
    {
        $tables = $this->getConnection()->createSchemaManager()->listTableNames();

        return array_diff([self::OLD_TABLE, self::OLD_LINKS], $tables) === []
            && $this->getConnection()->count('*', self::OLD_TABLE, ['deleted' => 0]) > 0;
    }

    /**
     * @return list<class-string>
     */
    public function getPrerequisites(): array
    {
        return [];
    }

    public function executeUpdate(): bool
    {
        $this->getConnection()->transactional(function (Connection $connection): void {
            $newUids = [];
            $rows = $connection->select(['*'], self::OLD_TABLE, ['deleted' => 0], [], ['uid' => 'ASC'])->fetchAllAssociative();
            foreach ($rows as $row) {
                $newUids[(int)$row['uid']] = $this->findOrCreate($connection, $row);
            }

            $people = [];
            $links = $connection->select(['*'], self::OLD_LINKS, [], [], ['uid_local' => 'ASC', 'sorting' => 'ASC'])->fetchAllAssociative();
            foreach ($links as $link) {
                $newUid = $newUids[(int)$link['uid_foreign']] ?? 0;
                if ($newUid > 0) {
                    $this->addLink($connection, (int)$link['uid_local'], $newUid);
                    $people[(int)$link['uid_local']] = true;
                }
            }
            foreach (array_keys($people) as $person) {
                $connection->update(
                    self::PERSON_TABLE,
                    ['name_suffix' => $connection->count('*', self::NEW_LINKS, ['uid_local' => $person])],
                    ['uid' => $person]
                );
            }

            // The old records stay in the database, so nothing is lost until the table is removed.
            $connection->update(self::OLD_TABLE, ['deleted' => 1], ['deleted' => 0]);
        });

        return true;
    }

    /**
     * Returns the name addition with the same texts in the same folder, or a new one.
     *
     * @param array<string, mixed> $row
     */
    private function findOrCreate(Connection $connection, array $row): int
    {
        $texts = [
            'name_suffix_short' => trim((string)$row['title_suffix_short']),
            'name_suffix_long' => trim((string)$row['title_suffix_long']),
        ];
        $comment = trim((string)$row['title_suffix_comment']);
        $common = ['pid' => (int)$row['pid'], 'hidden' => (int)$row['hidden'], 'sys_language_uid' => (int)$row['sys_language_uid']];

        $existing = $connection->select(['uid', 'name_suffix_comment'], self::NEW_TABLE, [...$texts, ...$common, 'deleted' => 0])->fetchAssociative();
        if ($existing === false) {
            $connection->insert(self::NEW_TABLE, [
                ...$common,
                ...$texts,
                'name_suffix_comment' => $comment,
                'crdate' => (int)$row['crdate'],
                'tstamp' => time(),
            ]);

            return (int)$connection->lastInsertId();
        }

        $existingComment = trim((string)$existing['name_suffix_comment']);
        if ($comment !== '' && !str_contains($existingComment, $comment)) {
            $connection->update(
                self::NEW_TABLE,
                ['name_suffix_comment' => trim($existingComment . "\n" . $comment), 'tstamp' => time()],
                ['uid' => (int)$existing['uid']]
            );
        }

        return (int)$existing['uid'];
    }

    /**
     * Adds the title after the name additions the person already has.
     */
    private function addLink(Connection $connection, int $person, int $uid): void
    {
        $links = $connection->select(['uid_foreign', 'sorting'], self::NEW_LINKS, ['uid_local' => $person])->fetchAllAssociative();
        if (!in_array($uid, array_map(intval(...), array_column($links, 'uid_foreign')), true)) {
            $connection->insert(self::NEW_LINKS, [
                'uid_local' => $person,
                'uid_foreign' => $uid,
                'sorting' => max([0, ...array_map(intval(...), array_column($links, 'sorting'))]) + 1,
            ]);
        }
    }

    private function getConnection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(self::NEW_TABLE);
    }
}
