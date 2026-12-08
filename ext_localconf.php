<?php
defined('TYPO3') or die();

use Taketool\PowermailMailapproval\Controller\OutputController;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;

// Frontend list/detail of approved mails (replaces powermail's Pi2, removed in powermail 13)
ExtensionUtility::configurePlugin(
    'PowermailMailapproval',
    'List',
    [OutputController::class => ['list', 'show']],
    [],
    ExtensionUtility::PLUGIN_TYPE_CONTENT_ELEMENT
);
