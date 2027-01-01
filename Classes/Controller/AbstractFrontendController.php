<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use KBM\Genealogy\Domain\PrivacyPolicy;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Service\ListAggregationService;
use KBM\Genealogy\Service\TreeSettingsService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Cache\CacheTag;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\LanguageAspect;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\RequestInterface;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * This file is part of the "Genealogical Table" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2023 Karl Molter <kontakt@karl-molter.de>
 */

/**
 * Settings, request arguments and paging shared by all frontend controllers
 */
abstract class AbstractFrontendController extends ActionController
{
    /** Records whose comments are only shown as title, see {@see \KBM\Genealogy\ViewHelpers\CommentViewHelper} */
    private const COMMENT_TABLES = ['location', 'surnames', 'givennames', 'titles', 'namesuffixes', 'profession'];

    /** Records with the link [ref], see {@see \KBM\Genealogy\ViewHelpers\ReferenceViewHelper}, and their sources */
    private const REFERENCE_TABLES = ['location', 'surnames', 'givennames', 'source'];

    /** Actions whose result is stored in the cache of the page */
    protected const CACHED_ACTIONS = [];

    public function __construct(
        protected readonly PersonRepository $personRepository,
        protected readonly ListAggregationService $listAggregationService,
        protected readonly TreeSettingsService $treeSettingsService
    ) {
    }

    /**
     * Runs the action with records in the default language: people and all related records, including photos, are not
     * translated. Otherwise Extbase skips them if the language of the page has the fallback type "strict" or "free".
     * The language of the page itself, which is used for labels and links, stays the same.
     */
    public function processRequest(RequestInterface $request): ResponseInterface
    {
        $context = GeneralUtility::makeInstance(Context::class);
        $pageLanguage = $context->getAspect('language');
        $context->setAspect('language', new LanguageAspect((int)$context->getPropertyFromAspect('language', 'id', 0), 0, LanguageAspect::OVERLAYS_OFF));
        try {
            return parent::processRequest($request);
        } finally {
            $context->setAspect('language', $pageLanguage);
        }
    }

    /**
     * Applies the settings of the displayed family tree, which override the settings of the site, and activates the
     * privacy policy for all queries of the action.
     */
    protected function initializeAction(): void
    {
        $this->refuseUncheckedArguments();
        $this->settings = $this->treeSettingsService->applyTo($this->settings, $this->resolveTreeFolders());
        $this->personRepository->setPrivacyPolicy(new PrivacyPolicy(
            enabled: (int)$this->resolveSettingValue('privacyEnabled', $this->resolveSettingValue('privacy', 1)) !== 0,
            deathAgo: $this->resolveIntSetting('privacyDeathAgo', 10),
            birthAgo: $this->resolveIntSetting('privacyBirthAgo', 110),
            showNames: (bool)$this->resolveSettingValue('showNameOfHiddenPerson', false)
        ));
        // Changed comments and sources have to appear on all cached pages.
        $tables = [
            ...($this->resolveIntSetting('showCommentsAsTitleTag', 0) === 1 ? self::COMMENT_TABLES : []),
            ...($this->resolveIntSetting('showReferenceLink', 0) === 1 ? self::REFERENCE_TABLES : []),
        ];
        if ($tables !== []) {
            $this->request->getAttribute('frontend.cache.collector')?->addCacheTags(
                ...array_map(static fn (string $table): CacheTag => new CacheTag('tx_genealogy_domain_model_' . $table), array_values(array_unique($tables)))
            );
        }
    }

    /**
     * Answers requests that send the arguments of a cached action in the body with "page not found".
     *
     * TYPO3 only checks the arguments of the web address (cHash). Those of the body are not part of the cache identifier, so
     * all visitors of the page would get the result. No link or form of the extension sends such a request.
     */
    private function refuseUncheckedArguments(): void
    {
        $body = $this->request->getParsedBody();
        $namespace = strtolower('tx_' . $this->request->getControllerExtensionName() . '_' . $this->request->getPluginName());
        if (is_array($body) && isset($body[$namespace]) && in_array($this->request->getControllerActionName(), static::CACHED_ACTIONS, true)) {
            $this->throwPageNotFound('The arguments of this action must be part of the web address.');
        }
    }

    protected function throwPageNotFound(string $reason): never
    {
        throw new PropagateResponseException(
            GeneralUtility::makeInstance(ErrorController::class)->pageNotFoundAction($this->request, $reason),
            1798800001
        );
    }

    /**
     * Returns the folder of the requested person, or 0 if there is no such person.
     */
    protected function resolveFolderOfRequestedPerson(): int
    {
        if (!$this->request->hasArgument('person')) {
            return 0;
        }
        $person = $this->request->getArgument('person');

        return $this->personRepository->findFolderOfPerson((int)(is_array($person) ? $person['__identity'] ?? 0 : $person));
    }

    /**
     * Returns the folders with the displayed people: the folder of the requested person or the folders of the list.
     *
     * @return list<int>
     */
    protected function resolveTreeFolders(): array
    {
        $folder = $this->resolveFolderOfRequestedPerson();

        return $folder > 0 ? [$folder] : $this->personRepository->findFolders($this->resolveStoragePageIds());
    }

    /**
     * Resolves a setting from common key variants.
     */
    protected function resolveSettingValue(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->settings)) {
            return $this->settings[$key];
        }

        $dotKey = 'settings.' . $key;
        if (array_key_exists($dotKey, $this->settings)) {
            return $this->settings[$dotKey];
        }

        if (isset($this->settings['settings']) && is_array($this->settings['settings']) && array_key_exists($key, $this->settings['settings'])) {
            return $this->settings['settings'][$key];
        }

        return $default;
    }

    /**
     * Resolves an integer setting that must not be lower than a minimum.
     */
    protected function resolveIntSetting(string $key, int $default, int $minimum = 0): int
    {
        return max($minimum, (int)$this->resolveSettingValue($key, $default));
    }

    /**
     * Resolves integer request arguments.
     */
    protected function resolveIntArgument(string $name, int $default = 0): int
    {
        return $this->request->hasArgument($name) ? (int)$this->request->getArgument($name) : $default;
    }

    /**
     * Resolves string request arguments.
     */
    protected function resolveStringArgument(string $name): string
    {
        return $this->request->hasArgument($name) ? trim((string)$this->request->getArgument($name)) : '';
    }

    /**
     * Falls back to the surname mode if a display mode is not supported.
     */
    protected function normalizeDisplayMode(string $displayMode): string
    {
        return $this->listAggregationService->isSupportedMode($displayMode) ? $displayMode : 'surnames';
    }

    /**
     * Resolves storage page ids from FlexForm settings.
     *
     * @return list<int>|null
     */
    protected function resolveStoragePageIds(): ?array
    {
        $storagePid = $this->resolveSettingValue('storagePid') ?? '';
        $values = is_array($storagePid) ? $storagePid : explode(',', (string)$storagePid);

        $pageIds = array_filter(array_map($this->extractRecordUid(...), $values));

        return $pageIds === [] ? null : array_values(array_unique($pageIds));
    }

    /**
     * Extracts the uid from FlexForm values like "12" or "pages_12". Invalid values result in 0.
     */
    protected function extractRecordUid(mixed $value): int
    {
        $value = trim((string)$value);
        if (str_contains($value, '_')) {
            [, $value] = explode('_', $value, 2);
        }

        return max(0, (int)$value);
    }

    /**
     * Resolves the page for links to people, which is the current page unless another page is configured.
     */
    protected function resolveDestinationPage(): int
    {
        $destinationPage = $this->resolveIntSetting('destinationPage', 0);

        return $destinationPage > 0 ? $destinationPage : $this->resolveCurrentPageUid();
    }

    /**
     * Resolves current frontend page uid.
     */
    protected function resolveCurrentPageUid(): int
    {
        return (int)$this->request->getAttribute('frontend.page.information')?->getId();
    }

    /**
     * Builds pager metadata including centered numeric page links for the requested page.
     *
     * @return array{
     *   currentPage:int,
     *   totalPages:int,
     *   hasPrevious:bool,
     *   hasNext:bool,
     *   previousPage:int,
     *   nextPage:int,
     *   pageLinks:list<int>
     * }
     */
    protected function buildPager(int $totalCount, int $itemsPerPage): array
    {
        $totalPages = max(1, (int)ceil($totalCount / $itemsPerPage));
        $currentPage = min(max(1, $this->resolveIntArgument('page', 1)), $totalPages);

        $maxPageLinks = $this->resolveIntSetting('pagerMaxPageLinks', 9, 1);
        $lastWindowStart = max(1, $totalPages - $maxPageLinks + 1);
        $windowStart = min(max(1, $currentPage - intdiv($maxPageLinks, 2)), $lastWindowStart);
        $windowEnd = min($totalPages, $windowStart + $maxPageLinks - 1);

        return [
            'currentPage' => $currentPage,
            'totalPages' => $totalPages,
            'hasPrevious' => $currentPage > 1,
            'hasNext' => $currentPage < $totalPages,
            'previousPage' => max(1, $currentPage - 1),
            'nextPage' => min($totalPages, $currentPage + 1),
            'pageLinks' => range($windowStart, $windowEnd),
        ];
    }

    /**
     * Redirects to an action of the PersonController.
     *
     * @param array<string, mixed> $arguments
     */
    protected function redirectToPersonAction(string $action, array $arguments, int $destinationPage): ResponseInterface
    {
        $this->uriBuilder->reset();
        if ($destinationPage > 0) {
            $this->uriBuilder->setTargetPageUid($destinationPage);
        }

        return $this->redirectToUri(
            $this->uriBuilder->uriFor($action, $arguments, 'Person', 'Genealogy', 'TopicIndex')
        );
    }
}
