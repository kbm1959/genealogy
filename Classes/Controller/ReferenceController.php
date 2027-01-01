<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use KBM\Genealogy\Domain\Model\Givennames;
use KBM\Genealogy\Domain\Model\Location;
use KBM\Genealogy\Domain\Model\ReferencedRecord;
use KBM\Genealogy\Domain\Model\Surnames;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Editing\RelatedRecords;
use KBM\Genealogy\Service\ListAggregationService;
use KBM\Genealogy\Service\TreeSettingsService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Extbase\Persistence\PersistenceManagerInterface;

/**
 * Shows the source of a surname, given name or place as further explanation
 *
 * The address contains the name or place and never the source, so nobody can read other sources by changing it.
 */
class ReferenceController extends AbstractFrontendController
{
    protected const CACHED_ACTIONS = ['show'];

    public const TYPES = [
        'surname' => Surnames::class,
        'givenname' => Givennames::class,
        'location' => Location::class,
    ];

    private ?ReferencedRecord $record = null;

    public function __construct(
        PersonRepository $personRepository,
        ListAggregationService $listAggregationService,
        TreeSettingsService $treeSettingsService,
        private readonly PersistenceManagerInterface $persistenceManager
    ) {
        parent::__construct($personRepository, $listAggregationService, $treeSettingsService);
    }

    protected function initializeAction(): void
    {
        $this->record = $this->findRecord();
        parent::initializeAction();
        // Also without an explanation, because the source or the setting may be added later.
        $this->request->getAttribute('frontend.cache.collector')?->addCacheTags(
            ...array_map(
                static fn (string $tag): CacheTag => new CacheTag($tag),
                [
                    ...array_map(static fn (string $table): string => 'tx_genealogy_domain_model_' . $table, ['surnames', 'givennames', 'location', 'source']),
                    ...$this->treeSettingsService->getCacheTags($this->findTreesOfRecord()),
                ]
            )
        );
    }

    /**
     * Several family trees can share the names and places of a data folder. One that shows the links is enough.
     *
     * @return list<int>
     */
    protected function resolveTreeFolders(): array
    {
        $folders = $this->findTreesOfRecord();
        foreach ($folders as $folder) {
            if ((int)($this->treeSettingsService->applyTo($this->settings, [$folder])['showReferenceLink'] ?? 0) === 1) {
                return [$folder];
            }
        }

        return $folders;
    }

    public function showAction(string $type = '', int $item = 0): ResponseInterface
    {
        // A record outside of all family trees has no settings that allow to show it.
        $isAllowed = $this->resolveIntSetting('showReferenceLink', 0) === 1 && $this->findTreesOfRecord() !== [];
        $this->view->assignMultiple([
            'type' => $type,
            'record' => $isAllowed ? $this->record : null,
            'source' => $isAllowed ? $this->record?->getReferenceSource() : null,
        ]);

        return $this->htmlResponse();
    }

    private function findRecord(): ?ReferencedRecord
    {
        $class = self::TYPES[$this->resolveStringArgument('type')] ?? null;
        $uid = $this->resolveIntArgument('item');
        if ($class === null || $uid <= 0) {
            return null;
        }
        $query = $this->persistenceManager->createQueryForType($class);
        $query->getQuerySettings()->setRespectStoragePage(false)->setRespectSysLanguage(false);

        return $query->matching($query->equals('uid', $uid))->execute()->getFirst();
    }

    /**
     * @return list<int>
     */
    private function findTreesOfRecord(): array
    {
        $pid = (int)$this->record?->getPid();

        return $pid <= 0 ? [] : array_values(array_filter(
            $this->personRepository->findFolders($this->resolveStoragePageIds()),
            static fn (int $folder): bool => $folder === $pid || RelatedRecords::getDataFolder($folder) === $pid
        ));
    }
}
