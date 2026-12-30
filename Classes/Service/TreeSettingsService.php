<?php

declare(strict_types=1);

namespace KBM\Genealogy\Service;

use TYPO3\CMS\Backend\Utility\BackendUtility;

/**
 * Lets the main folder of a family tree override some of the frontend settings of the site
 *
 * The values are read from "tx_genealogy" in the page TSconfig of the folder, with the same names as in the site
 * settings. A setting that is missing there keeps the value of the site.
 */
final class TreeSettingsService
{
    /**
     * If several trees are shown together, the highest value protects the people of all of them
     */
    private const PRIVACY_SETTINGS = ['privacyEnabled', 'privacyDeathAgo', 'privacyBirthAgo'];

    /**
     * If several trees are shown together, names, sources, comments and explanations are only shown if all of them allow it
     */
    private const SHOW_SETTINGS = ['showNameOfHiddenPerson', 'showSources', 'showCommentsAsTitleTag', 'showReferenceLink'];

    /**
     * If several trees are shown together, the value of the site is used
     */
    private const DISPLAY_SETTINGS = ['aliveMaxAge', 'listTopicsPerPage', 'searchBoxMinItemsToDisplay'];

    /**
     * Returns the frontend settings for the people of these folders.
     *
     * @param list<int> $folderUids
     * @param array<string, mixed> $siteSettings
     * @return array<string, mixed>
     */
    public function applyTo(array $siteSettings, array $folderUids): array
    {
        $treeSettings = array_map($this->readFolder(...), $folderUids);
        $settings = $siteSettings;

        foreach ([...self::PRIVACY_SETTINGS, ...self::SHOW_SETTINGS] as $name) {
            $values = array_filter(
                array_map(static fn (array $tree): mixed => $tree[$name] ?? $siteSettings[$name] ?? null, $treeSettings),
                static fn (mixed $value): bool => $value !== null
            );
            if ($values !== []) {
                $values = array_map(intval(...), $values);
                $settings[$name] = in_array($name, self::SHOW_SETTINGS, true) ? min($values) : max($values);
            }
        }

        if (count($treeSettings) === 1) {
            foreach (self::DISPLAY_SETTINGS as $name) {
                $settings[$name] = $treeSettings[0][$name] ?? $siteSettings[$name] ?? null;
            }
        }

        return array_filter($settings, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Returns the cache tags of all pages whose TSconfig applies to these folders. TYPO3 clears them when one of the
     * pages is saved.
     *
     * @param list<int> $folderUids
     * @return list<string>
     */
    public function getCacheTags(array $folderUids): array
    {
        $tags = [];
        foreach ($folderUids as $folderUid) {
            foreach (BackendUtility::BEgetRootLine($folderUid) as $page) {
                if ((int)$page['uid'] > 0) {
                    $tags['pages_' . (int)$page['uid']] = true;
                }
            }
        }

        return array_keys($tags);
    }

    /**
     * Returns the settings of a folder. Values other than numbers, "true" and "false" are ignored.
     *
     * @return array<string, int>
     */
    private function readFolder(int $folderUid): array
    {
        $tsConfig = BackendUtility::getPagesTSconfig($folderUid)['tx_genealogy.'] ?? [];
        $tsConfig = array_intersect_key($tsConfig, array_flip([...self::PRIVACY_SETTINGS, ...self::SHOW_SETTINGS, ...self::DISPLAY_SETTINGS]));
        $tsConfig = array_map(
            static fn (mixed $value): mixed => ['true' => 1, 'false' => 0][is_string($value) ? strtolower(trim($value)) : ''] ?? $value,
            $tsConfig
        );

        return array_map(intval(...), array_filter($tsConfig, is_numeric(...)));
    }
}
