<?php

declare(strict_types=1);

namespace KBM\Genealogy\Updates;

use KBM\Genealogy\Service\MediaListService;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Install\Updates\DatabaseUpdatedPrerequisite;
use TYPO3\CMS\Install\Updates\UpgradeWizardInterface;

/**
 * Moves the former poster of a person to the media file of this person
 */
final class MediaPosterWizard implements UpgradeWizardInterface
{
    private const TABLE = 'sys_file_reference';
    private const PERSON_TABLE = 'tx_genealogy_domain_model_person';

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    public function getTitle(): string
    {
        return 'Genealogy: connect the media posters with their media files';
    }

    public function getDescription(): string
    {
        return 'People had one media file and one media poster. Now every media file has a poster of its own. '
            . 'A poster of a person without a media file is not changed.';
    }

    public function updateNecessary(): bool
    {
        return $this->findPairs() !== [];
    }

    /**
     * @return list<class-string>
     */
    public function getPrerequisites(): array
    {
        return [DatabaseUpdatedPrerequisite::class];
    }

    public function executeUpdate(): bool
    {
        $pairs = $this->findPairs();
        $this->getConnection()->transactional(static function (Connection $connection) use ($pairs): void {
            foreach ($pairs as $poster => $media) {
                $connection->update(
                    self::TABLE,
                    ['tablenames' => self::TABLE, 'fieldname' => MediaListService::POSTER_FIELD, 'uid_foreign' => $media, 'sorting_foreign' => 1, 'tstamp' => time()],
                    ['uid' => $poster]
                );
                $connection->update(self::TABLE, [MediaListService::POSTER_FIELD => 1, 'tstamp' => time()], ['uid' => $media]);
            }
        });

        return true;
    }

    /**
     * @return array<int, int> Uids of the media files by uid of their poster
     */
    private function findPairs(): array
    {
        $files = ['media' => [], 'media_poster' => []];
        foreach (array_keys($files) as $field) {
            $rows = $this->getConnection()->select(
                ['uid', 'uid_foreign'],
                self::TABLE,
                ['tablenames' => self::PERSON_TABLE, 'fieldname' => $field, 'deleted' => 0, 't3ver_wsid' => 0],
                [],
                ['sorting_foreign' => 'ASC', 'uid' => 'ASC']
            );
            foreach ($rows->fetchAllAssociative() as $row) {
                $files[$field][(int)$row['uid_foreign']] ??= (int)$row['uid'];
            }
        }
        $pairs = [];
        foreach ($files['media_poster'] as $person => $poster) {
            if (isset($files['media'][$person])) {
                $pairs[$poster] = $files['media'][$person];
            }
        }

        return $pairs;
    }

    private function getConnection(): Connection
    {
        return $this->connectionPool->getConnectionForTable(self::TABLE);
    }
}
