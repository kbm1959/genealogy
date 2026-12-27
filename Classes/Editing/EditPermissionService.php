<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Decides whether the logged in website user may edit the people of a family tree
 *
 * The user groups are configured in "tx_genealogy" in the page TSconfig of the folder with the people:
 * - editGroups: may propose changes
 * - editWithoutReviewGroups: may change people directly
 */
final class EditPermissionService
{
    public function __construct(private readonly Context $context)
    {
    }

    public function canEdit(int $folder): bool
    {
        return $this->isInGroups($folder, 'editGroups') || $this->canEditWithoutReview($folder);
    }

    public function canEditWithoutReview(int $folder): bool
    {
        return $this->isInGroups($folder, 'editWithoutReviewGroups');
    }

    /**
     * Returns the uid of the logged in user, or 0.
     */
    public function getUserUid(): int
    {
        $user = $this->context->getAspect('frontend.user');

        return $user->get('isLoggedIn') ? (int)$user->get('id') : 0;
    }

    public function getUserName(): string
    {
        return (string)$this->context->getPropertyFromAspect('frontend.user', 'username', '');
    }

    private function isInGroups(int $folder, string $setting): bool
    {
        if ($folder <= 0 || $this->getUserUid() === 0) {
            return false;
        }

        // Groups 0, -1 and -2 are no real groups, they stand for all, anonymous and logged in users.
        $allowedGroups = array_filter(
            GeneralUtility::intExplode(',', (string)(BackendUtility::getPagesTSconfig($folder)['tx_genealogy.'][$setting] ?? ''), true),
            static fn (int $group): bool => $group > 0
        );

        return array_intersect($allowedGroups, $this->context->getPropertyFromAspect('frontend.user', 'groupIds', [])) !== [];
    }
}
