<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller\Backend;

use KBM\Genealogy\Backend\ModuleMenu;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Editing\ChangePresenter;
use KBM\Genealogy\Editing\ChangeRequestRepository;
use KBM\Genealogy\Editing\ChangeRequestStatus;
use KBM\Genealogy\Editing\EditableFields;
use KBM\Genealogy\Editing\PersonDataService;
use KBM\Genealogy\Editing\PhotoUploads;
use KBM\Genealogy\Editing\ReviewFilter;
use KBM\Genealogy\EventListener\DataFolderTsConfigListener;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Messaging\FlashMessage;
use TYPO3\CMS\Core\Messaging\FlashMessageService;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;

/**
 * Backend module to accept or reject the changes proposed on the website
 *
 * Accepted changes are saved with the permissions of the backend user, who also appears in the record history.
 *
 * @phpstan-import-type ChangeRequest from ChangeRequestRepository
 */
#[AsController]
final class ReviewController
{
    private const LABELS = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_edit.xlf:';
    private const PERSON_TABLE = DataFolderTsConfigListener::PERSON_TABLE;

    public function __construct(
        private readonly ModuleTemplateFactory $moduleTemplateFactory,
        private readonly UriBuilder $uriBuilder,
        private readonly FlashMessageService $flashMessageService,
        private readonly ConnectionPool $connectionPool,
        private readonly ChangeRequestRepository $changeRequestRepository,
        private readonly PersonDataService $personDataService,
        private readonly ChangePresenter $changePresenter,
        private readonly PersonRepository $personRepository,
        private readonly PhotoUploads $photoUploads,
        private readonly ModuleMenu $moduleMenu
    ) {
    }

    public function listAction(ServerRequestInterface $request): ResponseInterface
    {
        $listParameters = $this->resolveListParameters($request);
        $data = $request->getParsedBody();
        if (is_array($data) && isset($data['filter'])) {
            // The filter becomes part of the address, so reloading the list and going back to it keep the filter.
            $filter = ReviewFilter::fromParameters($data['filter']);
            $url = $this->uriBuilder->buildUriFromRoute('genealogy_review', ['show' => 'all', 'filter' => $filter->toParameters()]);

            return new RedirectResponse((string)$url, 303);
        }

        $showAll = isset($listParameters['show']);
        $filter = ReviewFilter::fromParameters($listParameters['filter'] ?? []);
        $folders = array_values(array_filter($this->changeRequestRepository->findFolders(), $this->mayReview(...)));
        // One more than displayed, to know whether there are more.
        $changeRequests = $this->changeRequestRepository->findForReview(!$showAll, $folders, $filter, $filter->limit + 1);
        $hasMore = count($changeRequests) > $filter->limit;

        $days = [];
        foreach (array_slice($changeRequests, 0, $filter->limit) as $changeRequest) {
            $changeRequest['personLabel'] = $this->getPersonLabel($changeRequest);
            $changeRequest['fields'] = implode(', ', array_column($this->changePresenter->buildRows($changeRequest['changes'], $changeRequest['person'], $changeRequest['pid']), 'label'));
            $days[date('d.m.Y', $changeRequest['crdate'])][] = $this->addStatus($changeRequest);
        }

        return $this->createModuleTemplate($request)
            ->assignMultiple([
                'days' => $days,
                'showAll' => $showAll,
                'hasMore' => $hasMore,
                'filter' => $filter,
                'isFiltered' => $filter->toParameters() !== [],
                'listParameters' => $listParameters,
                'limits' => ReviewFilter::LIMITS,
                'editors' => $showAll ? $this->changeRequestRepository->findEditors($folders) : [],
                'reviewers' => $showAll ? $this->changeRequestRepository->findReviewers($folders) : [],
            ])
            ->renderResponse('Review/List');
    }

    public function showAction(ServerRequestInterface $request): ResponseInterface
    {
        $changeRequest = $this->changeRequestRepository->findByUid((int)($request->getQueryParams()['uid'] ?? 0));
        if ($changeRequest === null || !$this->mayReview($changeRequest['pid'])) {
            return $this->redirectWithMessage('review.error.access', ContextualFeedbackSeverity::ERROR);
        }

        $isOpen = $changeRequest['status'] === ChangeRequestStatus::Open;
        $current = $this->getCurrentValues($changeRequest);
        // The values of a decided change are history, a comparison with the current values would only be confusing.
        $rows = $this->changePresenter->buildRows($changeRequest['changes'], $changeRequest['person'], $changeRequest['pid'], $isOpen ? $current : null);

        return $this->createModuleTemplate($request)
            ->assignMultiple([
                'changeRequest' => $this->addStatus($changeRequest),
                'personLabel' => $this->getPersonLabel($changeRequest),
                'folder' => BackendUtility::getRecord('pages', $changeRequest['pid'], 'title')['title'] ?? '',
                'isOpen' => $isOpen,
                'canAccept' => $current !== null,
                'similarPeople' => $isOpen && $changeRequest['is_new'] ? $this->findSimilarPeople($changeRequest) : [],
                'rows' => $isOpen ? $this->changePresenter->addPreviews($rows) : $rows,
                'hasConflict' => in_array(true, array_column($rows, 'isConflict'), true),
                'newRecords' => $isOpen && $current !== null
                    ? $this->personDataService->findNewRecords($changeRequest['person'], $changeRequest['pid'], $changeRequest['changes'])
                    : [],
                'existingRecords' => $isOpen ? $this->personDataService->findExistingDescriptions($changeRequest['pid'], $changeRequest['changes']) : [],
                'version' => $this->buildVersion($current),
                'listParameters' => $this->resolveListParameters($request),
            ])
            ->renderResponse('Review/Show');
    }

    public function decideAction(ServerRequestInterface $request): ResponseInterface
    {
        $data = (array)$request->getParsedBody();
        $changeRequest = $this->changeRequestRepository->findByUid((int)($data['uid'] ?? 0));
        if ($changeRequest === null || !$this->mayReview($changeRequest['pid'])) {
            return $this->redirectWithMessage('review.error.access', ContextualFeedbackSeverity::ERROR);
        }

        $comment = mb_substr(trim(is_string($data['comment'] ?? null) ? $data['comment'] : ''), 0, 2000);
        $decision = $data['decision'] ?? '';
        if ($decision === 'reject') {
            return $this->close($changeRequest, ChangeRequestStatus::Rejected, $comment)
                ? $this->redirectWithMessage('review.done.reject')
                : $this->redirectWithMessage('review.error.closed', ContextualFeedbackSeverity::WARNING);
        }
        if ($decision !== 'accept') {
            return $this->redirectToReview($changeRequest['uid']);
        }

        // The reviewer has to see the values that get overwritten.
        $current = $this->getCurrentValues($changeRequest);
        $hasConflict = in_array(true, array_column($this->changePresenter->buildRows($changeRequest['changes'], $changeRequest['person'], $changeRequest['pid'], $current), 'isConflict'), true);
        if (
            $current === null
            || ($data['version'] ?? '') !== $this->buildVersion($current)
            || ($hasConflict && ($data['override'] ?? '') !== '1')
        ) {
            $this->addMessage('review.error.conflict', ContextualFeedbackSeverity::WARNING);
            return $this->redirectToReview($changeRequest['uid']);
        }

        return $this->accept($changeRequest, $comment);
    }

    /**
     * Returns the parameters of the list: none for the open proposals, otherwise "show" and the filter.
     *
     * @return array{show?: 'all', filter?: array<string, int|string>}
     */
    private function resolveListParameters(ServerRequestInterface $request): array
    {
        $parameters = $request->getQueryParams();

        return ($parameters['show'] ?? '') === 'all'
            ? ['show' => 'all', 'filter' => ReviewFilter::fromParameters($parameters['filter'] ?? [])->toParameters()]
            : [];
    }

    /**
     * Saves everything or nothing.
     *
     * @param ChangeRequest $changeRequest
     */
    private function accept(array $changeRequest, string $comment): ResponseInterface
    {
        $connection = $this->connectionPool->getConnectionForTable(ChangeRequestRepository::TABLE);
        $connection->beginTransaction();
        try {
            // Closing comes first: if two people accept the same proposal, only one of them gets further.
            if (!$this->close($changeRequest, ChangeRequestStatus::Accepted, $comment)) {
                $connection->rollBack();
                return $this->redirectWithMessage('review.error.closed', ContextualFeedbackSeverity::WARNING);
            }
            $result = $this->personDataService->save($changeRequest['person'], $changeRequest['pid'], $changeRequest['changes'], $this->getBackendUser());
            if ($result->errors !== []) {
                throw new \RuntimeException(implode(' ', $result->errors), 1798380003);
            }
            if ($changeRequest['person'] === 0) {
                $this->changeRequestRepository->setCreatedPerson($changeRequest['uid'], $result->personUid);
            }
            $connection->commit();
        } catch (\Throwable $exception) {
            try {
                $this->personDataService->discardPhotos();
            } finally {
                $connection->rollBack();
            }
            $this->addMessage('review.error.save', ContextualFeedbackSeverity::ERROR, $exception->getMessage());

            return $this->redirectToReview($changeRequest['uid']);
        }

        $this->photoUploads->removeUnusedFiles();

        return $this->redirectWithMessage('review.done.accept');
    }

    /**
     * @param ChangeRequest $changeRequest
     */
    private function close(array $changeRequest, ChangeRequestStatus $status, string $comment): bool
    {
        $user = $this->getBackendUser()->user;

        return $this->changeRequestRepository->close($changeRequest['uid'], $status, (int)$user['uid'], (string)$user['username'], $comment);
    }

    /**
     * Returns the current values of the person, or null if they were deleted or moved to another family tree.
     * A new person starts with empty values.
     *
     * @param ChangeRequest $changeRequest
     * @return array<string, string>|null
     */
    private function getCurrentValues(array $changeRequest): ?array
    {
        if ($changeRequest['is_new'] && $changeRequest['person'] === 0) {
            return $this->personDataService->getDefaultValues();
        }
        $record = BackendUtility::getRecord(self::PERSON_TABLE, $changeRequest['person'], 'pid');

        return (int)($record['pid'] ?? 0) === $changeRequest['pid'] ? $this->personDataService->getValues($changeRequest['person']) : null;
    }

    /**
     * @param array<string, string>|null $values
     */
    private function buildVersion(?array $values): string
    {
        return hash('sha256', json_encode($values, JSON_THROW_ON_ERROR));
    }

    /**
     * Returns whether the backend user may edit people in this folder.
     */
    private function mayReview(int $folder): bool
    {
        $user = $this->getBackendUser();

        // In a workspace, the accepted values would not appear on the website.
        return $user->workspace === 0 && ($user->isAdmin() || (
            $user->check('tables_modify', self::PERSON_TABLE)
            && BackendUtility::readPageAccess($folder, $user->getPagePermsClause(Permission::CONTENT_EDIT)) !== false
        ));
    }

    /**
     * @param ChangeRequest $changeRequest
     * @return array<string, mixed>
     */
    private function addStatus(array $changeRequest): array
    {
        return [...$changeRequest, 'statusKey' => $changeRequest['direct'] ? 'direct' : (string)$changeRequest['status']->value];
    }

    /**
     * @param ChangeRequest $changeRequest
     */
    private function getPersonLabel(array $changeRequest): string
    {
        $record = BackendUtility::getRecord(self::PERSON_TABLE, $changeRequest['person']);
        $label = match (true) {
            $record !== null => BackendUtility::getRecordTitle(self::PERSON_TABLE, $record),
            $changeRequest['is_new'] => $this->changePresenter->buildNewPersonName($changeRequest['changes']),
            default => '[' . $changeRequest['person'] . ']',
        };

        return $changeRequest['is_new'] ? sprintf($this->translate('list.newPerson'), $label) : $label;
    }

    /**
     * Finds people who may be the same as the new person. The editor does not see those hidden by the privacy settings.
     *
     * @param ChangeRequest $changeRequest
     * @return array<int, string>
     */
    private function findSimilarPeople(array $changeRequest): array
    {
        $changes = $changeRequest['changes'];

        return $this->personRepository->findSimilarPeople(
            $changeRequest['pid'],
            $changes[EditableFields::SURNAME]['new'] ?? '',
            EditableFields::splitGivenNames($changes[EditableFields::GIVEN_NAMES]['new'] ?? '')[0] ?? '',
            (int)($changes['birth_year']['new'] ?? 0)
        );
    }

    private function createModuleTemplate(ServerRequestInterface $request): ModuleTemplate
    {
        $moduleTemplate = $this->moduleTemplateFactory->create($request);
        $moduleTemplate->setTitle($this->translate('review.title'));
        $this->moduleMenu->addFunctions($moduleTemplate, ModuleMenu::REVIEW);

        return $moduleTemplate;
    }

    private function redirectWithMessage(string $label, ContextualFeedbackSeverity $severity = ContextualFeedbackSeverity::OK): ResponseInterface
    {
        $this->addMessage($label, $severity);

        return new RedirectResponse((string)$this->uriBuilder->buildUriFromRoute('genealogy_review'), 303);
    }

    private function redirectToReview(int $uid): ResponseInterface
    {
        return new RedirectResponse((string)$this->uriBuilder->buildUriFromRoute('genealogy_review.show', ['uid' => $uid]), 303);
    }

    private function addMessage(string $label, ContextualFeedbackSeverity $severity, string ...$arguments): void
    {
        $this->flashMessageService->getMessageQueueByIdentifier()->enqueue(
            new FlashMessage(vsprintf($this->translate($label), $arguments), '', $severity, true)
        );
    }

    private function translate(string $label): string
    {
        return $GLOBALS['LANG']->sL(self::LABELS . $label);
    }

    private function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }
}
