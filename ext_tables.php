<?php
defined('TYPO3') || die();

\TYPO3\CMS\Core\Utility\ExtensionManagementUtility::addStaticFile(
	'genealogy',
	'Configuration/TypoScript',
	'Genealogical Table'
);
