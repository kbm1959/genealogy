<?php

declare(strict_types=1);

namespace KBM\Genealogy\Backend;

use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\Menu\Menu;
use TYPO3\CMS\Backend\Template\Components\Menu\MenuItem;
use TYPO3\CMS\Backend\Template\ModuleTemplate;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Menu in the header of the backend module to choose the function. Only administrators have a choice.
 *
 * TYPO3 14 displays only one menu, so the family tree is chosen on the page.
 */
final class ModuleMenu
{
    public const LABELS = 'LLL:EXT:genealogy/Resources/Private/Language/locallang_maintenance.xlf:';
    public const REVIEW = 'genealogy_review';
    public const FUNCTIONS = ['genealogy_review', 'genealogy_review.orphans', 'genealogy_review.duplicates', 'genealogy_review.deleted', 'genealogy_review.backup', 'genealogy_review.notifications'];

    public function __construct(private readonly UriBuilder $uriBuilder)
    {
    }

    /**
     * @param array<string, int> $parameters For the links to the other functions
     */
    public function addFunctions(ModuleTemplate $moduleTemplate, string $activeRoute, array $parameters = []): void
    {
        if (!$GLOBALS['BE_USER']->isAdmin()) {
            return;
        }
        $menu = GeneralUtility::makeInstance(Menu::class)
            ->setIdentifier('genealogyFunctions')
            ->setLabel($GLOBALS['LANG']->sL(self::LABELS . 'function'));
        foreach (self::FUNCTIONS as $route) {
            $menu->addMenuItem(
                GeneralUtility::makeInstance(MenuItem::class)
                    ->setTitle($GLOBALS['LANG']->sL(self::LABELS . 'function.' . $route))
                    ->setHref((string)$this->uriBuilder->buildUriFromRoute($route, $route === self::REVIEW ? [] : $parameters))
                    ->setActive($route === $activeRoute)
            );
        }
        $moduleTemplate->getDocHeaderComponent()->getMenuRegistry()->addMenu($menu);
    }
}
