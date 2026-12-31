<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller\Backend;

use KBM\Genealogy\Backend\ModuleMenu;
use KBM\Genealogy\Maintenance\Backups;
use KBM\Genealogy\Maintenance\DeletedRecords;
use KBM\Genealogy\Maintenance\DuplicateFinder;
use KBM\Genealogy\Maintenance\FamilyTree;
use KBM\Genealogy\Maintenance\FamilyTreeFinder;
use KBM\Genealogy\Maintenance\OrphanFinder;
use KBM\Genealogy\Maintenance\RecordMerger;
use KBM\Genealogy\Maintenance\RecordRelations;
use KBM\Genealogy\Notification\NotificationMailer;
use KBM\Genealogy\Notification\NotificationService;
use KBM\Genealogy\Notification\Occasion;
use KBM\Genealogy\Notification\OccasionTexts;
use KBM\Genealogy\Notification\Subscription;
use KBM\Genealogy\Notification\SubscriptionRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Http\Response;
use TYPO3\CMS\Core\Http\Stream;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\SysLog\Action\Database as DatabaseAction;
use TYPO3\CMS\Core\SysLog\Error as LogError;
use TYPO3\CMS\Core\SysLog\Type as LogType;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Functions of the backend module that tidy up and save the family trees, only for administrators
 */
#[AsController]
final class MaintenanceController
{
    private const ORPHANS = 'genealogy_review.orphans';
    private const DUPLICATES = 'genealogy_review.duplicates';
    private const DELETED = 'genealogy_review.deleted';
    private const BACKUP = 'genealogy_review.backup';
    private const NOTIFICATIONS = 'genealogy_review.notifications';
    /** More check boxes could exceed the limit of PHP for submitted values (max_input_vars) */
    private const MAX_ITEMS = 500;
    /** Choices for the minimum age of deleted records, in days */
    private const AGES = [0, 30, 90, 365];
    private const SECONDS_PER_DAY = 86400;
    private const PREVIEW_DAYS = 30;

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly UriBuilder $uriBuilder,
        private readonly FlashMessageService $flashMessageService,
        private readonly ModuleMenu $moduleMenu,
        private readonly FamilyTreeFinder $familyTreeFinder,
        private readonly OrphanFinder $orphanFinder,
        private readonly DuplicateFinder $duplicateFinder,
        private readonly RecordMerger $recordMerger,
        private readonly DeletedRecords $deletedRecords,
        private readonly Backups $backups,
        private readonly RecordRelations $relations,
        private readonly SubscriptionRepository $subscriptionRepository,
        private readonly NotificationService $notificationService,
        private readonly NotificationMailer $notificationMailer
    ) {
    }

    public function orphansAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $trees = $this->findLiveTrees();
        $tree = $this->resolveTree($trees, $request->getQueryParams());
        $report = $tree === null ? null : $this->orphanFinder->find($tree);
        $sections = $labels = [];
        if ($report !== null) {
            $sections = array_filter([
                'empty' => ['items' => $report['empty']],
                'ownerless' => ['items' => $report['ownerless']],
                ...$report['unused'],
                'broken' => ['items' => $report['broken']],
                'groups' => ['items' => $report['groups'], 'more' => $report['moreGroups']],
            ], static fn (array $section): bool => $section['items'] !== []);
            foreach ($sections as $key => $section) {
                $label = isset($section['label']) ? sprintf($this->translate('orphans.unused'), $section['label']) : $this->translate('orphans.' . $key);
                $labels[$key] = sprintf('%s (%d)', $label, count($section['items']) + ($section['more'] ?? 0));
            }
        }
        $chosen = $this->resolveSection($labels, $request->getQueryParams());
        $items = $sections[$chosen]['items'] ?? [];
        // The other two only have links to the forms, their length does not matter.
        $canDelete = !in_array($chosen, ['', 'broken', 'groups'], true);

        return $this->createModuleTemplate($request, self::ORPHANS, $trees, $tree)
            ->assignMultiple([
                'sections' => $labels,
                'section' => $chosen,
                'canDelete' => $canDelete,
                'items' => $canDelete ? array_slice($items, 0, self::MAX_ITEMS) : $items,
                'more' => $canDelete ? max(0, count($items) - self::MAX_ITEMS) : $sections[$chosen]['more'] ?? 0,
            ])
            ->renderResponse('Maintenance/Orphans');
    }

    public function deleteOrphansAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $data = (array)$request->getParsedBody();
        $tree = $this->resolveTree($this->findLiveTrees(), $data, false);
        $view = array_intersect_key($data, ['section' => '', 'hidden' => '']);
        $selected = is_array($data['items'] ?? null) ? $data['items'] : [];
        if ($tree === null || $selected === []) {
            return $this->redirect(self::ORPHANS, $tree, $view, 'error.selection', ContextualFeedbackSeverity::WARNING);
        }

        // Somebody may have used a record since the report was displayed.
        $deletable = $this->orphanFinder->findDeletable($tree);
        $commands = [];
        $number = $skipped = 0;
        foreach ($selected as $item) {
            [$table, $uid] = [...explode(':', is_string($item) ? $item : ''), '', ''];
            if (isset($deletable[$table][(int)$uid])) {
                $commands[$table][(int)$uid]['delete'] = 1;
                $number++;
            } else {
                $skipped++;
            }
        }
        if ($commands !== []) {
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start([], $commands, $this->getBackendUser());
            $dataHandler->process_cmdmap();
            if ($dataHandler->errorLog !== []) {
                return $this->redirect(self::ORPHANS, $tree, $view, 'error.save', ContextualFeedbackSeverity::ERROR, implode(' ', $dataHandler->errorLog));
            }
        }
        if ($skipped > 0) {
            $this->addMessage('orphans.skipped', ContextualFeedbackSeverity::WARNING, $skipped);
        }

        return $number > 0 ? $this->redirect(self::ORPHANS, $tree, $view, 'orphans.done', ContextualFeedbackSeverity::OK, $number) : $this->redirect(self::ORPHANS, $tree, $view);
    }

    public function duplicatesAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $trees = $this->findLiveTrees();
        $tree = $this->resolveTree($trees, $request->getQueryParams());
        $withHidden = ($request->getQueryParams()['hidden'] ?? '') === '1';

        $report = $tree === null ? ['people' => [], 'records' => [], 'hidden' => 0] : $this->duplicateFinder->find($tree, $withHidden);
        $sections = $report['records'];
        if ($report['people'] !== []) {
            $sections = [RecordRelations::PERSON => ['label' => $this->translate('duplicates.people'), 'groups' => $report['people']], ...$sections];
        }
        $labels = array_map(static fn (array $section): string => sprintf('%s (%d)', $section['label'], count($section['groups'])), $sections);
        $chosen = $this->resolveSection($labels, $request->getQueryParams());

        return $this->createModuleTemplate($request, self::DUPLICATES, $trees, $tree)
            ->assignMultiple([
                'sections' => $labels,
                'section' => $chosen,
                'canMerge' => $chosen !== RecordRelations::PERSON,
                'groups' => $sections[$chosen]['groups'] ?? [],
                'hidden' => $report['hidden'],
                'withHidden' => $withHidden,
            ])
            ->renderResponse('Maintenance/Duplicates');
    }

    public function mergeAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $data = (array)$request->getParsedBody();
        $tree = $this->resolveTree($this->findLiveTrees(), $data, false);
        $view = array_intersect_key($data, ['section' => '', 'hidden' => '']);
        $group = $this->findSubmittedGroup($tree, $data);
        $kept = (int)($data['keep'] ?? 0);
        $removed = array_values(array_diff(array_map(intval(...), is_array($data['merge'] ?? null) ? $data['merge'] : []), [$kept]));
        if ($group === null || $removed === [] || array_diff([$kept, ...$removed], $group['uids']) !== [] || $group['table'] === RecordRelations::PERSON) {
            return $this->redirect(self::DUPLICATES, $tree, $view, 'error.selection', ContextualFeedbackSeverity::WARNING);
        }

        try {
            $number = $this->recordMerger->merge($group['table'], $kept, $removed, $this->getBackendUser());
        } catch (\Throwable $exception) {
            return $this->redirect(self::DUPLICATES, $tree, $view, 'error.save', ContextualFeedbackSeverity::ERROR, $exception->getMessage());
        }
        $title = $this->relations->findTitles($group['table'], [$kept])[$kept] ?? '';

        return $this->redirect(self::DUPLICATES, $tree, $view, 'duplicates.done', ContextualFeedbackSeverity::OK, $title, $number);
    }

    /**
     * Marks the records of a group as different ones, or removes this mark.
     */
    public function markAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $data = (array)$request->getParsedBody();
        $tree = $this->resolveTree($this->findLiveTrees(), $data, false);
        $view = array_intersect_key($data, ['section' => '', 'hidden' => '']);
        $group = $this->findSubmittedGroup($tree, $data);
        if ($group === null) {
            return $this->redirect(self::DUPLICATES, $tree, $view, 'error.selection', ContextualFeedbackSeverity::WARNING);
        }
        if (($data['mark'] ?? '') === '0') {
            $this->duplicateFinder->unmarkAsDifferent($group['table'], $group['uids']);

            return $this->redirect(self::DUPLICATES, $tree, $view, 'duplicates.unmarked');
        }
        $this->duplicateFinder->markAsDifferent($group['table'], $group['uids']);

        return $this->redirect(self::DUPLICATES, $tree, $view, 'duplicates.marked');
    }

    public function deletedAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        // The chosen family tree stays in the menu after its last deleted record was removed.
        $trees = $this->findTreesWithDeletedRecords((int)($request->getQueryParams()['tree'] ?? 0));
        $tree = $this->resolveTree($trees, $request->getQueryParams());
        $age = (int)($request->getQueryParams()['age'] ?? 0);
        $age = in_array($age, self::AGES, true) ? $age : 0;
        $deletedBefore = $GLOBALS['EXEC_TIME'] - $age * self::SECONDS_PER_DAY;

        return $this->createModuleTemplate($request, self::DELETED, $trees, $tree)
            ->assignMultiple([
                'report' => $tree === null ? null : $this->deletedRecords->find($tree, $deletedBefore),
                'age' => $age,
                'ages' => self::AGES,
                'deletedBefore' => $deletedBefore,
                'latestBackup' => $tree === null ? null : $this->backups->findLatest($tree),
            ])
            ->renderResponse('Maintenance/Deleted');
    }

    public function removeDeletedAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $data = (array)$request->getParsedBody();
        $tree = $this->resolveTree($this->findTreesWithDeletedRecords(), $data, false);
        // Records deleted after the page was displayed stay.
        $deletedBefore = min((int)($data['deletedBefore'] ?? 0), $GLOBALS['EXEC_TIME']);
        if ($tree === null || $deletedBefore <= 0 || ($data['confirm'] ?? '') !== '1') {
            return $this->redirect(self::DELETED, $tree, [], 'deleted.error.confirm', ContextualFeedbackSeverity::WARNING);
        }

        try {
            $number = $this->deletedRecords->remove($tree, $deletedBefore);
        } catch (\Throwable $exception) {
            return $this->redirect(self::DELETED, $tree, [], 'error.save', ContextualFeedbackSeverity::ERROR, $exception->getMessage());
        }
        $this->log(
            DatabaseAction::DELETE,
            'Genealogy: %d deleted records of the family tree "%s" (folder %d) were removed from the database',
            [$number, $tree->title, $tree->uid]
        );

        return $this->redirect(self::DELETED, $tree, [], 'deleted.done', ContextualFeedbackSeverity::OK, $number, $tree->title);
    }

    public function backupAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $trees = $this->findLiveTrees();

        // The complete database is the first choice, not a family tree. The other functions start with the tree of this link.
        return $this->createModuleTemplate($request, self::BACKUP, $trees, $this->resolveTree($trees, $request->getQueryParams(), false))
            ->assignMultiple(['backups' => $this->backups->findAll(), 'folder' => Backups::FOLDER])
            ->renderResponse('Maintenance/Backup');
    }

    public function createBackupAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $data = (array)$request->getParsedBody();
        $tree = $this->resolveTree($this->findLiveTrees(), $data, false);
        if ($tree === null && ($data['tree'] ?? '') !== '0') {
            return $this->redirect(self::BACKUP, null, [], 'error.selection', ContextualFeedbackSeverity::WARNING);
        }

        // Big databases need more time than a normal page.
        set_time_limit(0);
        try {
            $name = $this->backups->create($tree);
        } catch (\Throwable $exception) {
            return $this->redirect(self::BACKUP, $tree, [], 'backup.error', ContextualFeedbackSeverity::ERROR, $exception->getMessage());
        }
        $this->log(DatabaseAction::INSERT, 'Genealogy: the backup "%s" was created', [$name]);

        return $this->redirect(self::BACKUP, $tree, [], 'backup.done', ContextualFeedbackSeverity::OK, $name);
    }

    public function downloadBackupAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $name = $request->getQueryParams()['file'] ?? '';
        $file = is_string($name) ? $this->backups->findFile($name) : null;
        if ($file === null) {
            return $this->redirect(self::BACKUP, null, [], 'backup.missing', ContextualFeedbackSeverity::WARNING);
        }

        return new Response(new Stream($file), 200, [
            'Content-Type' => 'application/gzip',
            'Content-Length' => (string)filesize($file),
            'Content-Disposition' => 'attachment; filename="' . $name . '"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function deleteBackupAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $name = ((array)$request->getParsedBody())['file'] ?? '';
        if (!is_string($name) || !$this->backups->delete($name)) {
            return $this->redirect(self::BACKUP, null, [], 'backup.missing', ContextualFeedbackSeverity::WARNING);
        }
        $this->log(DatabaseAction::DELETE, 'Genealogy: the backup "%s" was deleted', [$name]);

        return $this->redirect(self::BACKUP, null, [], 'backup.deleted', ContextualFeedbackSeverity::OK, $name);
    }

    public function notificationsAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $trees = $this->findLiveTrees();
        $tree = $this->resolveTree($trees, $request->getQueryParams());
        $texts = new OccasionTexts($GLOBALS['LANG']);
        $today = new \DateTimeImmutable('today');
        $subscriptions = [];
        foreach ($tree === null ? [] : $this->subscriptionRepository->findInFolders($tree->folders) as $subscription) {
            $subscriptions[] = [
                'subscription' => $subscription,
                'lastRun' => $subscription->lastRun === '' ? '' : $texts->formatDate(new \DateTimeImmutable($subscription->lastRun), false),
                'occasions' => array_map(
                    static fn (Occasion $occasion): array => ['day' => $texts->buildDay($occasion->date, $today), 'title' => $texts->buildTitle($occasion)],
                    $this->notificationService->findNext($subscription, $today, self::PREVIEW_DAYS)
                ),
            ];
        }

        return $this->createModuleTemplate($request, self::NOTIFICATIONS, $trees, $tree)
            ->assignMultiple([
                'subscriptions' => $subscriptions,
                'days' => self::PREVIEW_DAYS,
                'table' => Subscription::TABLE,
                // The same folder as for all other records of the family tree except people
                'folder' => $tree === null ? 0 : (int)(BackendUtility::getPagesTSconfig($tree->uid)['tx_genealogy.']['dataFolder'] ?? $tree->uid),
            ])
            ->renderResponse('Maintenance/Notifications');
    }

    /**
     * Sends the email to the backend user, not to the recipient.
     */
    public function testNotificationAction(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isAllowed()) {
            return $this->denyAccess();
        }
        $data = (array)$request->getParsedBody();
        $tree = $this->resolveTree($this->findLiveTrees(), $data, false);
        $subscription = $this->subscriptionRepository->findByUid((int)($data['notification'] ?? 0));
        if ($tree === null || $subscription === null) {
            return $this->redirect(self::NOTIFICATIONS, $tree, [], 'error.selection', ContextualFeedbackSeverity::WARNING);
        }

        $texts = new OccasionTexts($GLOBALS['LANG']);
        $address = (string)($this->getBackendUser()->user['email'] ?? '');
        $today = new \DateTimeImmutable('today');
        $severity = ContextualFeedbackSeverity::WARNING;
        try {
            $occasions = $this->notificationService->findNext($subscription, $today, self::PREVIEW_DAYS);
            if (!GeneralUtility::validEmail($address)) {
                $message = $texts->translate('module.test.noAddress');
            } elseif ($occasions === []) {
                $message = $texts->translate('module.test.nothing', self::PREVIEW_DAYS);
            } else {
                $this->notificationMailer->send($subscription, $occasions, $today, $address);
                $message = $texts->translate('module.test.done', $address);
                $severity = ContextualFeedbackSeverity::OK;
            }
        } catch (\Throwable $exception) {
            $message = $texts->translate('module.test.error', $exception->getMessage());
            $severity = ContextualFeedbackSeverity::ERROR;
        }
        $this->flashMessageService->getMessageQueueByIdentifier()->enqueue(new FlashMessage($message, '', $severity, true));

        return $this->redirect(self::NOTIFICATIONS, $tree);
    }

    /**
     * @return array<int, FamilyTree>
     */
    private function findLiveTrees(): array
    {
        return array_filter($this->familyTreeFinder->findAll(), static fn (FamilyTree $tree): bool => !$tree->isDeleted && $tree->livePeople > 0);
    }

    /**
     * @return array<int, FamilyTree>
     */
    private function findTreesWithDeletedRecords(int $chosenTree = 0): array
    {
        return array_filter($this->familyTreeFinder->findAll(), static fn (FamilyTree $tree): bool => $tree->deletedRecords > 0 || $tree->uid === $chosenTree);
    }

    /**
     * @param array<int, FamilyTree> $trees
     * @param array<mixed> $parameters
     * @param bool $useFirst Whether to start with the first one. Changes need an explicit choice.
     */
    private function resolveTree(array $trees, array $parameters, bool $useFirst = true): ?FamilyTree
    {
        $uid = is_scalar($parameters['tree'] ?? null) ? (int)$parameters['tree'] : 0;

        return $trees[$uid] ?? ($useFirst && $trees !== [] ? reset($trees) : null);
    }

    /**
     * Returns the key of the chosen part of a report, or of the first one if there is nothing left in the chosen part.
     *
     * @param array<string, string> $labels By key
     * @param array<mixed> $parameters
     */
    private function resolveSection(array $labels, array $parameters): string
    {
        $section = $parameters['section'] ?? '';

        return is_string($section) && isset($labels[$section]) ? $section : (string)array_key_first($labels);
    }

    /**
     * Returns the group of possible duplicates from a form, but only if the current report still contains it.
     *
     * @param array<mixed> $data
     * @return array{table:string, uids:list<int>}|null
     */
    private function findSubmittedGroup(?FamilyTree $tree, array $data): ?array
    {
        if ($tree === null) {
            return null;
        }
        $table = is_string($data['table'] ?? null) ? $data['table'] : '';
        $key = is_string($data['group'] ?? null) ? $data['group'] : '';
        $report = $this->duplicateFinder->find($tree, true);
        foreach ($table === RecordRelations::PERSON ? $report['people'] : $report['records'][$table]['groups'] ?? [] as $group) {
            if ($group['key'] === $key) {
                return ['table' => $table, 'uids' => array_column($group['items'], 'uid')];
            }
        }

        return null;
    }

    /**
     * @param array<int, FamilyTree> $trees
     */
    private function createModuleTemplate(ServerRequestInterface $request, string $route, array $trees, ?FamilyTree $tree): ModuleTemplate
    {
        $moduleTemplate = $this->moduleTemplateFactory->create($request);
        $moduleTemplate->setTitle($this->translate('function.' . $route), $tree?->title ?? '');
        $this->moduleMenu->addFunctions($moduleTemplate, $route, $tree === null ? [] : ['tree' => $tree->uid]);

        return $moduleTemplate->assignMultiple(['route' => $route, 'trees' => $trees, 'tree' => $tree]);
    }

    /**
     * The functions change records of all users and do not know workspaces.
     */
    private function isAllowed(): bool
    {
        return $this->getBackendUser()->isAdmin() && $this->getBackendUser()->workspace === 0;
    }

    private function denyAccess(): ResponseInterface
    {
        return $this->redirect(ModuleMenu::REVIEW, null, [], 'error.access', ContextualFeedbackSeverity::ERROR);
    }

    /**
     * @param array<mixed> $view Parameters to display the same part of the report again
     */
    private function redirect(string $route, ?FamilyTree $tree, array $view = [], string $label = '', ContextualFeedbackSeverity $severity = ContextualFeedbackSeverity::OK, string|int ...$arguments): ResponseInterface
    {
        if ($label !== '') {
            $this->addMessage($label, $severity, ...$arguments);
        }

        $parameters = $tree === null ? [] : ['tree' => $tree->uid, ...array_filter($view, is_string(...))];

        return new RedirectResponse((string)$this->uriBuilder->buildUriFromRoute($route, $parameters), 303);
    }

    private function addMessage(string $label, ContextualFeedbackSeverity $severity, string|int ...$arguments): void
    {
        $this->flashMessageService->getMessageQueueByIdentifier()->enqueue(
            new FlashMessage(vsprintf($this->translate($label), $arguments), '', $severity, true)
        );
    }

    /**
     * @param list<string|int> $arguments
     */
    private function log(int $action, string $message, array $arguments): void
    {
        $this->getBackendUser()->writelog(LogType::DB, $action, LogError::MESSAGE, null, $message, $arguments);
    }

    private function translate(string $label): string
    {
        return $GLOBALS['LANG']->sL(ModuleMenu::LABELS . $label);
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
