<?php
defined('TYPO3') or die();

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

$cType = ExtensionUtility::registerPlugin(
    'PowermailMailapproval',
    'List',
    'LLL:EXT:powermail_mailapproval/Resources/Private/Language/locallang_db.xlf:plugin.list.title',
    'powermail_mailapproval-module',
    'forms',
    'LLL:EXT:powermail_mailapproval/Resources/Private/Language/locallang_db.xlf:plugin.list.description'
);

ExtensionManagementUtility::addToAllTCAtypes('tt_content', '--div--;Configuration,pi_flexform,', $cType, 'after:subheader');
ExtensionManagementUtility::addPiFlexFormValue(
    '*',
    'FILE:EXT:powermail_mailapproval/Configuration/FlexForms/List.xml',
    $cType
);
