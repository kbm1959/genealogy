<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use Doctrine\DBAL\ArrayParameterType;
use KBM\Genealogy\Domain\Address;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Finds the addresses that can be taken over from partners and parents
 */
#[Autoconfigure(public: true)]
final class AddressService
{
    private const TABLE_PREFIX = 'tx_genealogy_domain_model_';

    public function __construct(private readonly ConnectionPool $connectionPool)
    {
    }

    /**
     * Returns the partners and parents of a person. The privacy policy is not applied.
     *
     * @return list<int>
     */
    public function findRelatives(int $personUid): array
    {
        $queryBuilder = $this->createQueryBuilder('marriage');
        $person = $queryBuilder->createNamedParameter($personUid, Connection::PARAM_INT);
        $marriages = $queryBuilder
            ->select('self', 'spouse')
            ->from(self::TABLE_PREFIX . 'marriage')
            ->where($queryBuilder->expr()->or($queryBuilder->expr()->eq('self', $person), $queryBuilder->expr()->eq('spouse', $person)))
            ->orderBy('uid', 'DESC')
            ->executeQuery()
            ->fetchAllAssociative();
        $relatives = array_map(
            static fn (array $marriage): int => (int)$marriage['self'] === $personUid ? (int)$marriage['spouse'] : (int)$marriage['self'],
            $marriages
        );

        $queryBuilder = $this->createQueryBuilder('person');
        $parents = $queryBuilder
            ->select('mother', 'father')
            ->from(self::TABLE_PREFIX . 'person')
            ->where($queryBuilder->expr()->eq('uid', $queryBuilder->createNamedParameter($personUid, Connection::PARAM_INT)))
            ->executeQuery()
            ->fetchAssociative() ?: [];
        foreach ($parents as $parent) {
            $relatives[] = $this->parseUid($parent);
        }

        return array_values(array_unique(array_filter($relatives, static fn (int $uid): bool => $uid > 0 && $uid !== $personUid)));
    }

    /**
     * Returns the addresses in use. People without one are missing.
     *
     * @param list<int> $personUids
     * @return array<int, array{pid:int, name:string, address:string, address_zip:string, city:int, address_latitude:string, address_longitude:string}>
     *         By uid of the person, in the order of the uids
     */
    public function findAddresses(array $personUids): array
    {
        if ($personUids === []) {
            return [];
        }
        $queryBuilder = $this->createQueryBuilder('person');
        $rows = $queryBuilder
            ->select('uid', 'pid', 'label_name', ...Address::FIELDS)
            ->from(self::TABLE_PREFIX . 'person')
            ->where(
                $queryBuilder->expr()->in('uid', $queryBuilder->createNamedParameter($personUids, ArrayParameterType::INTEGER)),
                $queryBuilder->expr()->eq('address_in_use', 1)
            )
            ->executeQuery()
            ->fetchAllAssociativeIndexed();

        $addresses = [];
        foreach ($personUids as $uid) {
            $city = $this->parseUid($rows[$uid]['city'] ?? '');
            if (!isset($rows[$uid]) || ($city === 0 && trim((string)$rows[$uid]['address']) === '')) {
                continue;
            }
            $values = array_map(static fn (mixed $value): string => trim((string)$value), $rows[$uid]);
            $addresses[$uid] = ['pid' => (int)$rows[$uid]['pid'], 'name' => $values['label_name'], 'city' => $city] + array_intersect_key($values, array_flip(Address::FIELDS));
        }

        return $addresses;
    }

    /**
     * Older references contain the name of the table as prefix.
     */
    private function parseUid(mixed $reference): int
    {
        return preg_match('/(\d+)$/', trim(explode(',', (string)$reference)[0]), $matches) === 1 ? (int)$matches[1] : 0;
    }

    private function createQueryBuilder(string $table): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(self::TABLE_PREFIX . $table);
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $queryBuilder;
    }
}
