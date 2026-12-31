<?php

declare(strict_types=1);

namespace KBM\Genealogy\UserFuncs;

use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * DataHandler hook which builds the label of a person record from surname, given names and birth date
 *
 * @author Karl Molter <molter@fh-trier.de>
 */
class PostProcessLabel
{
    private const TABLE = 'tx_genealogy_domain_model_person';
    private const LABEL_UNKNOWN = 'LLL:EXT:genealogy/Resources/Private/Language/locallang.xlf:tx_genealogy_domain_model.unknown';

    /**
     * @var list<int> Uids of the people saved by the current DataHandler run
     */
    private array $savedUids = [];

    /**
     * Called for every record the backend saves. The label has to wait until everything is saved, because
     * a new person is not connected to their given names yet.
     *
     * @param string $status "new" or "update"
     * @param string $table db table
     * @param string $id record uid, or a placeholder like "NEW123" for a new record
     * @param array $fieldArray record
     * @param DataHandler $pObj parent object
     */
    public function processDatamap_afterDatabaseOperations(string $status, string $table, string $id, array &$fieldArray, DataHandler $pObj): void
    {
        if ($table === self::TABLE) {
            $this->savedUids[] = (int)($pObj->substNEWwithIDs[$id] ?? $id);
        }
    }

    /**
     * Called once after all records and their relations are saved.
     */
    public function processDatamap_afterAllOperations(DataHandler $pObj): void
    {
        foreach ($this->savedUids as $uid) {
            $this->updateLabel($uid);
        }
        $this->savedUids = [];
    }

    /**
     * Also for changes without DataHandler
     */
    public function updateLabel(int $uid): void
    {
        $person = GeneralUtility::makeInstance(PersonRepository::class)->findByUid($uid);
        if (!$person instanceof Person) {
            return;
        }

        GeneralUtility::makeInstance(ConnectionPool::class)
            ->getConnectionForTable(self::TABLE)
            ->update(self::TABLE, ['label_name' => $this->buildLabel($person)], ['uid' => $uid]);
    }

    /**
     * Example: "Muster, Anna Maria (01.02.1803)"
     */
    private function buildLabel(Person $person): string
    {
        $unknown = GeneralUtility::makeInstance(LanguageServiceFactory::class)
            ->createFromUserPreferences($GLOBALS['BE_USER'])
            ->sL(self::LABEL_UNKNOWN);

        return sprintf(
            '%s, %s (%s)',
            $this->joinNames($person->getBirthName(), 'getSnName') ?: $unknown,
            $this->joinNames($person->getFirstName(), 'getGnName') ?: $unknown,
            $this->formatBirthDate($person->getBirthDay(), $person->getBirthMonth(), $person->getBirthYear()) ?: $unknown
        );
    }

    /**
     * Formats the birth date as d.m.Y. Unknown parts are replaced by "x", a completely unknown date is empty.
     */
    private function formatBirthDate(int $day, int $month, int $year): string
    {
        if ($day === 0 && $month === 0 && $year === 0) {
            return '';
        }

        if ($day === 0 || $month === 0 || $year === 0) {
            return sprintf(
                '%s.%s.%s',
                $day === 0 ? 'xx' : sprintf('%02d', $day),
                $month === 0 ? 'xx' : sprintf('%02d', $month),
                $year === 0 ? 'xxxx' : $year
            );
        }

        return (new \DateTime(sprintf('%04d-%02d-%02d', $year, $month, $day)))->format('d.m.Y');
    }

    /**
     * @param iterable<object>|null $names
     */
    private function joinNames(?iterable $names, string $getter): string
    {
        $items = [];
        foreach ($names ?? [] as $name) {
            $items[] = $name->$getter();
        }

        return implode(' ', $items);
    }
}
