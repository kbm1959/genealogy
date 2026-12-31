<?php

declare(strict_types=1);

namespace KBM\Genealogy\Controller;

use KBM\Genealogy\Domain\Model\Person;
use KBM\Genealogy\Domain\Repository\PersonRepository;
use KBM\Genealogy\Editing\AddressInput;
use KBM\Genealogy\Editing\ChangePresenter;
use KBM\Genealogy\Editing\ChangeRequestRepository;
use KBM\Genealogy\Editing\ChangeRequestStatus;
use KBM\Genealogy\Editing\EditableFields;
use KBM\Genealogy\Editing\EditContext;
use KBM\Genealogy\Editing\EditFormBuilder;
use KBM\Genealogy\Editing\EditPermissionService;
use KBM\Genealogy\Editing\PersonDataService;
use KBM\Genealogy\Editing\PhotoUploads;
use KBM\Genealogy\Editing\RelatedRecords;
use KBM\Genealogy\Service\ListAggregationService;
use KBM\Genealogy\Service\TreeSettingsService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\UploadedFileInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\SecurityAspect;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Security\RequestToken;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Utility\LocalizationUtility;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * Lets authorized website users propose changes of people and new people
 *
 * None of the actions is cached. Each action checks the permission itself, because its address can be opened directly.
 */
class ChangeRequestController extends AbstractFrontendController
{
    private const TOKEN_SCOPE = 'genealogy/change-request';
    private const MAX_OPEN_PROPOSALS = 100;
    private const MAX_MESSAGE_LENGTH = 2000;
    private const NOTICES = ['submitted', 'saved', 'unchanged', 'withdrawn', 'notOpen'];

    public function __construct(
        PersonRepository $personRepository,
        ListAggregationService $listAggregationService,
        TreeSettingsService $treeSettingsService,
        private readonly EditPermissionService $permissionService,
        private readonly PersonDataService $personDataService,
        private readonly EditFormBuilder $formBuilder,
        private readonly RelatedRecords $relatedRecords,
        private readonly ChangeRequestRepository $changeRequestRepository,
        private readonly ChangePresenter $changePresenter,
        private readonly PhotoUploads $photoUploads,
        private readonly AddressInput $addressInput,
        private readonly ConnectionPool $connectionPool,
        private readonly Context $context,
        private readonly LoggerInterface $logger
    ) {
        parent::__construct($personRepository, $listAggregationService, $treeSettingsService);
    }

    /**
     * Shows the changes of the user with their status.
     */
    public function listAction(): ResponseInterface
    {
        $userUid = $this->permissionService->getUserUid();
        if ($userUid === 0) {
            $this->denyAccess();
        }

        $changeRequests = $this->changeRequestRepository->findByUser($userUid, $this->resolveTreeFolders());
        $people = $this->personRepository->findByUids(array_column($changeRequests, 'person'));
        foreach ($changeRequests as &$changeRequest) {
            $person = $people[$changeRequest['person']] ?? null;
            // The person may have become hidden after the change was submitted.
            $isNotCreated = $changeRequest['person'] === 0;
            $isVisible = $isNotCreated || ($person !== null && $this->personRepository->isVisible($person));
            $changeRequest['newName'] = $isNotCreated ? $this->changePresenter->buildNewPersonName($changeRequest['changes']) : '';
            $changeRequest['personRecord'] = $person;
            $changeRequest['isVisible'] = $isVisible;
            $changeRequest['rows'] = $isVisible ? $this->changePresenter->addPreviews(
                $this->changePresenter->buildRows($changeRequest['changes'], $changeRequest['person'], $changeRequest['pid'], applyPrivacy: true)
            ) : [];
            $changeRequest['statusKey'] = $changeRequest['direct'] ? 'direct' : (string)$changeRequest['status']->value;
            $changeRequest['isOpen'] = $changeRequest['status'] === ChangeRequestStatus::Open;
        }
        unset($changeRequest);

        // The latest change is shown completely, the previous ones are grouped by day.
        $latestChangeRequest = array_shift($changeRequests);
        $previousDays = [];
        foreach ($changeRequests as $previousChangeRequest) {
            $previousDays[date('d.m.Y', $previousChangeRequest['crdate'])][] = $previousChangeRequest;
        }

        $notice = $this->resolveStringArgument('notice');
        $this->view->assignMultiple([
            'latestChangeRequest' => $latestChangeRequest,
            'previousDays' => $previousDays,
            'notice' => in_array($notice, self::NOTICES, true) ? $notice : '',
            'requestToken' => RequestToken::create(self::TOKEN_SCOPE),
        ]);

        return $this->htmlResponse();
    }

    public function editAction(): ResponseInterface
    {
        return $this->renderOpenRequestOrValues($this->resolveContextOfPerson(), []);
    }

    public function submitAction(): ResponseInterface
    {
        $context = $this->resolveContextOfPerson();

        // The language menu of the website can link to the address of a submitted form.
        return $this->request->getMethod() === 'POST' ? $this->submit($context) : $this->redirect('edit', null, null, $context->getArguments());
    }

    /**
     * Shows the form for a new person. Without a relation to the person the editor comes from, it asks for the relation.
     */
    public function newAction(): ResponseInterface
    {
        $context = $this->resolveContextOfNewPerson();
        $relation = $this->resolveStringArgument('relation');
        if ($context->relative !== null && $relation === '') {
            $this->view->assignMultiple([
                'person' => $context->relative,
                'relations' => [...$this->formBuilder->findPossibleRelations($context->relative), 'other'],
            ]);

            return $this->htmlResponse();
        }

        return $this->renderOpenRequestOrValues(
            $context,
            $context->relative === null ? [] : $this->formBuilder->getValuesForRelative($context->relative, $relation)
        );
    }

    public function createAction(): ResponseInterface
    {
        $context = $this->resolveContextOfNewPerson();

        return $this->request->getMethod() === 'POST' ? $this->submit($context) : $this->redirect('new', null, null, $context->getArguments());
    }

    /**
     * Saves the submitted form as proposal or directly, or shows it again if something is wrong.
     */
    private function submit(EditContext $context): ResponseInterface
    {
        $personUid = $context->getPersonUid();
        $folder = $context->folder;
        $userUid = $this->permissionService->getUserUid();
        $openRequest = $context->openRequest;
        $isTokenValid = $this->isTokenValid();

        $current = $this->getCurrentValues($context);
        $input = $this->request->hasArgument('data') ? $this->request->getArgument('data') : [];
        ['input' => $input, 'errors' => $uploadErrors] = $this->processPhotos(is_array($input) ? $input : [], $userUid, $isTokenValid);
        $input = $this->relatedRecords->parseInput($this->addressInput->separateZip($input, $folder), $current, $folder, $this->formBuilder->findPeople($folder));
        ['input' => $input, 'error' => $addressError] = $this->addressInput->replaceOldAddress($input, $current, $folder);
        $original = json_decode($this->resolveStringArgument('original'), true, 2);
        ['values' => $values, 'changes' => $changes, 'errors' => $errors] = EditableFields::process(
            $input,
            $current,
            is_array($original) ? $original : []
        );
        $errors = [
            ...$errors,
            ...array_diff_key($this->relatedRecords->validatePeople($personUid, $folder, $changes), $errors),
            ...array_diff_key($this->personDataService->validateTypes($folder, $changes), $errors),
            ...array_diff_key($this->relatedRecords->validateCountries($changes), $errors),
            ...$this->validatePhotoCount($personUid, $values),
            ...$uploadErrors,
            ...$addressError === '' ? [] : [AddressInput::KEEP => $addressError],
            ...$context->isNew() ? $this->validateNewPerson($values) : [],
        ];
        $message = mb_substr(mb_scrub($this->resolveStringArgument('message'), 'UTF-8'), 0, self::MAX_MESSAGE_LENGTH);
        $similarPeople = $context->isNew() ? $this->personRepository->findSimilarPeople(
            $folder,
            $values[EditableFields::SURNAME],
            EditableFields::splitGivenNames($values[EditableFields::GIVEN_NAMES])[0] ?? '',
            (int)$values['birth_year']
        ) : [];

        $formError = match (true) {
            $this->isRequestTooLarge() => 'tooLarge',
            !$isTokenValid => 'token',
            $original !== $current => 'outdated',
            $errors !== [] => 'summary',
            $similarPeople !== [] && $this->resolveStringArgument('isDifferentPerson') !== '1' => 'similar',
            $openRequest === null && $changes !== []
                && $this->changeRequestRepository->countOpenByUser($userUid) >= self::MAX_OPEN_PROPOSALS => 'tooMany',
            default => '',
        };
        if ($formError !== '') {
            return $this->renderForm($context, $values, $message, $errors, $formError, $similarPeople);
        }

        if ($changes === []) {
            // Submitting the original values takes back an earlier proposal.
            $isWithdrawn = $openRequest !== null && $this->changeRequestRepository->close($openRequest['uid'], ChangeRequestStatus::Withdrawn);
            return $this->redirectToList($isWithdrawn ? 'withdrawn' : 'unchanged', $context->getArguments());
        }

        $isDirect = $this->permissionService->canEditWithoutReview($folder);
        $connection = $this->connectionPool->getConnectionForTable(ChangeRequestRepository::TABLE);
        $connection->beginTransaction();
        try {
            $isReplaced = $openRequest !== null && $this->changeRequestRepository->close($openRequest['uid'], ChangeRequestStatus::Replaced);
            if ($context->isNew() && $openRequest !== null && !$isReplaced) {
                // The proposal was accepted a moment ago. Another one would create the person twice.
                $connection->rollBack();
                return $this->redirectToList('notOpen', ['changeRequest' => $openRequest['uid']]);
            }
            $requestUid = $this->changeRequestRepository->add($folder, $personUid, $userUid, $this->permissionService->getUserName(), $this->changePresenter->addTexts($changes, $folder, $personUid), $message, $isDirect);
            if ($isDirect) {
                $result = $this->personDataService->saveAsWebsiteUser($personUid, $folder, $changes);
                if ($result->errors !== []) {
                    throw new \RuntimeException(implode("\n", $result->errors), 1798380001);
                }
                if ($context->isNew()) {
                    $this->changeRequestRepository->setCreatedPerson($requestUid, $result->personUid);
                }
            }
            $connection->commit();
        } catch (\Throwable $exception) {
            try {
                $this->personDataService->discardPhotos();
            } finally {
                $connection->rollBack();
            }
            $this->logger->error('Change of person {person} could not be saved', ['person' => $personUid, 'exception' => $exception]);

            return $this->renderForm($context, $values, $message, [], 'save', $similarPeople);
        }

        return $this->redirectToList(
            $isDirect ? 'saved' : 'submitted',
            $context->relative === null && $context->isNew() ? ['changeRequest' => $requestUid] : ['person' => $context->getArguments()['person']]
        );
    }

    public function withdrawAction(): ResponseInterface
    {
        $changeRequest = $this->changeRequestRepository->findByUid($this->resolveIntArgument('changeRequest'));
        $userUid = $this->permissionService->getUserUid();
        if ($userUid === 0 || $changeRequest === null || $changeRequest['fe_user'] !== $userUid || !$this->isTokenValid()) {
            $this->denyAccess();
        }

        return $this->redirectToList(
            $this->changeRequestRepository->close($changeRequest['uid'], ChangeRequestStatus::Withdrawn) ? 'withdrawn' : 'notOpen',
            ['changeRequest' => $changeRequest['uid']]
        );
    }

    /**
     * Proposals for new people have no person yet, so the proposal determines the family tree.
     */
    protected function resolveTreeFolders(): array
    {
        if (!$this->request->hasArgument('person')) {
            $changeRequest = $this->findOwnRequest();
            if ($changeRequest !== null) {
                return [$changeRequest['pid']];
            }
        }

        return parent::resolveTreeFolders();
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findOwnRequest(): ?array
    {
        $uid = $this->resolveIntArgument('changeRequest');
        $changeRequest = $uid > 0 ? $this->changeRequestRepository->findByUid($uid) : null;
        $userUid = $this->permissionService->getUserUid();

        return $userUid > 0 && $changeRequest !== null && $changeRequest['fe_user'] === $userUid ? $changeRequest : null;
    }

    private function resolveContextOfPerson(): EditContext
    {
        $person = $this->resolveEditablePerson();

        return new EditContext(
            (int)$person->getPid(),
            person: $person,
            openRequest: $this->changeRequestRepository->findOpen((int)$person->getUid(), $this->permissionService->getUserUid())
        );
    }

    /**
     * A new person belongs to the family tree of the person the editor comes from, or of the proposal that is continued.
     */
    private function resolveContextOfNewPerson(): EditContext
    {
        $relative = $this->request->hasArgument('person') ? $this->resolveEditablePerson() : null;
        if ($this->resolveIntArgument('changeRequest') === 0) {
            return $relative === null ? $this->denyAccess() : new EditContext((int)$relative->getPid(), relative: $relative);
        }

        $changeRequest = $this->findOwnRequest();
        if ($changeRequest === null || !$changeRequest['is_new'] || !$this->permissionService->canEdit($changeRequest['pid'])) {
            $this->denyAccess();
        }
        if ($changeRequest['status'] !== ChangeRequestStatus::Open) {
            throw new PropagateResponseException($this->redirectToList('notOpen', ['changeRequest' => $changeRequest['uid']]), 1798380004);
        }

        return new EditContext($changeRequest['pid'], openRequest: $changeRequest);
    }

    /**
     * Returns the requested person if the user may see and edit them.
     */
    private function resolveEditablePerson(): Person
    {
        $personUid = $this->resolveIntArgument('person');
        $person = $this->personRepository->findByUids([$personUid])[$personUid] ?? null;
        if (
            $person === null
            || !$this->permissionService->canEdit((int)$person->getPid())
            || !$this->personRepository->isUidVisibleByCurrentPolicy($personUid)
        ) {
            $this->denyAccess();
        }

        return $person;
    }

    /**
     * @return array<string, string>
     */
    private function getCurrentValues(EditContext $context): array
    {
        return $context->isNew()
            ? $this->personDataService->getDefaultValues()
            : $this->formBuilder->getEditableValues($context->getPersonUid()) ?? $this->denyAccess();
    }

    /**
     * Stores uploaded photos and replaces them by their names.
     *
     * @param array<mixed> $input
     * @return array{input:array<mixed>,errors:array<string, string>}
     */
    private function processPhotos(array $input, int $userUid, bool $isTokenValid): array
    {
        $uploads = $this->request->getUploadedFiles()['uploads'] ?? [];
        $errors = [];
        for ($number = 1; $number <= EditableFields::MAX_NEW_ROWS; $number++) {
            $prefix = EditableFields::PHOTO . '_new' . $number . '_';
            $field = $prefix . EditableFields::ROW_FILE;
            // The checkbox of a photo that was uploaded before is off.
            $isDiscarded = ($input[$field] ?? null) === '';
            // The form contains the name of a photo that was uploaded before.
            $name = is_string($input[$field] ?? null) ? $input[$field] : '';
            $input[$field] = $this->photoUploads->isOwnFile($name, $userUid) ? $name : '';

            $upload = is_array($uploads) ? $uploads[$field] ?? null : null;
            if ($isTokenValid && $upload instanceof UploadedFileInterface && $upload->getError() !== UPLOAD_ERR_NO_FILE) {
                ['name' => $input[$field], 'date' => $date, 'error' => $error] = $this->photoUploads->store($upload, $userUid);
                if (trim((string)($input[$prefix . EditableFields::PHOTO_DATE] ?? '')) === '') {
                    $input[$prefix . EditableFields::PHOTO_DATE] = $date;
                }
                if ($error !== '') {
                    $errors[$field] = $error;
                }
            } elseif ($isDiscarded) {
                foreach (array_keys(EditableFields::getRowDefaults(EditableFields::PHOTO)) as $name) {
                    unset($input[$prefix . $name]);
                }
            }
        }

        return ['input' => $input, 'errors' => $errors];
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string> Message key by field
     */
    private function validatePhotoCount(int $personUid, array $values): array
    {
        $count = count($this->personDataService->findPhotos($personUid, includeHidden: true));
        $newPhotos = [];
        foreach ($values as $field => $value) {
            $row = EditableFields::parseRowField($field);
            if (($row['kind'] ?? '') !== EditableFields::PHOTO) {
                continue;
            }
            if ($row['name'] === EditableFields::ROW_DELETE && $value === '1') {
                $count--;
            } elseif ($row['name'] === EditableFields::ROW_FILE && $value !== '') {
                $newPhotos[] = $field;
            }
        }

        return array_fill_keys(array_slice($newPhotos, max(0, PersonDataService::MAX_PHOTOS - $count)), 'photoLimit');
    }

    /**
     * @param array<string, string> $values
     * @return array<string, string> Message key by field
     */
    private function validateNewPerson(array $values): array
    {
        return array_filter([
            EditableFields::SURNAME => $values[EditableFields::SURNAME] . $values[EditableFields::GIVEN_NAMES] === '' ? 'nameRequired' : '',
            'gender' => $values['gender'] === '' ? 'genderRequired' : '',
        ]);
    }

    /**
     * PHP drops all data of a request that is larger than "post_max_size".
     */
    private function isRequestTooLarge(): bool
    {
        return $this->request->getMethod() === 'POST' && !$this->request->hasArgument('data')
            && (int)($this->request->getServerParams()['CONTENT_LENGTH'] ?? 0) > 0
            && !$this->request->hasArgument('original');
    }

    /**
     * @param array<string, string> $values Values that differ from the current ones
     */
    private function renderOpenRequestOrValues(EditContext $context, array $values): ResponseInterface
    {
        $current = $this->getCurrentValues($context);
        $proposed = array_map(static fn (array $change): string => $change['new'], $context->openRequest['changes'] ?? []);

        return $this->renderForm(
            $context,
            [...$current, ...$values, ...array_intersect_key($proposed, $current)],
            $context->openRequest['message'] ?? ''
        );
    }

    /**
     * @param array<string, string> $values
     * @param array<string, string> $errors Message key by field or event
     * @param array<int, string> $similarPeople Existing people who may be the same as the new one
     */
    private function renderForm(
        EditContext $context,
        array $values,
        string $message,
        array $errors = [],
        string $formError = '',
        array $similarPeople = []
    ): ResponseInterface {
        $this->view->getRenderingContext()->setControllerAction('Edit');
        $this->view->assignMultiple([
            'person' => $context->person ?? $context->relative,
            'isNew' => $context->isNew(),
            'formAction' => $context->isNew() ? 'create' : 'submit',
            'formArguments' => $context->getArguments(),
            ...$this->formBuilder->build($context, $values, $errors),
            'message' => $message,
            'errors' => $errors,
            'formError' => $formError,
            'similarPeople' => $similarPeople,
            'hasOpenRequest' => $context->openRequest !== null,
            'isDirect' => $this->permissionService->canEditWithoutReview($context->folder),
            'genders' => $this->changePresenter->getGenderOptions(),
            'marriageTypes' => $this->changePresenter->getMarriageTypeOptions(),
            'precisions' => $this->changePresenter->getPrecisionOptions(),
            'maxFileSize' => PhotoUploads::getMaxFileSize(),
            'maxRequestSize' => GeneralUtility::getBytesFromSizeMeasurement((string)ini_get('post_max_size')),
            // Needed to notice changes made by others while the form is open
            'original' => json_encode($this->getCurrentValues($context), JSON_THROW_ON_ERROR),
            'requestToken' => RequestToken::create(self::TOKEN_SCOPE),
        ]);

        return $this->htmlResponse();
    }

    /**
     * Protects against forms that other websites send in the name of the user.
     */
    private function isTokenValid(): bool
    {
        $token = SecurityAspect::provideIn($this->context)->getReceivedRequestToken();

        return $this->request->getMethod() === 'POST' && $token instanceof RequestToken && $token->scope === self::TOKEN_SCOPE;
    }

    /**
     * @param array<string, int> $arguments Person or proposal, which determines the family tree of the list
     */
    private function redirectToList(string $notice, array $arguments): ResponseInterface
    {
        return $this->redirect('list', null, null, ['notice' => $notice, ...$arguments]);
    }

    private function denyAccess(): never
    {
        throw new PropagateResponseException(
            GeneralUtility::makeInstance(ErrorController::class)->accessDeniedAction(
                $this->request,
                (string)LocalizationUtility::translate('LLL:EXT:genealogy/Resources/Private/Language/locallang_edit.xlf:error.notAllowed')
            ),
            1798380002
        );
    }
}
