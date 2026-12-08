<?php
declare(strict_types=1);

namespace Taketool\PowermailMailapproval\Updates;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Replaces powermail's upgrade wizard "powermailPluginUpdater" (see Configuration/Services.yaml).
 *
 * powermail 13 removed the Pi2 plugin (frontend list). Pi2 content elements exist in two forms:
 * - CType "powermail_pi2" (migrated by powermail 12): orphaned in powermail 13
 * - CType "list" + list_type "powermail_pi2" (older): powermail's wizard would give them an empty
 *   CType and drop their whole FlexForm
 * Both are moved to this extension's list plugin first, FlexForm unchanged (same field names),
 * together with the backend group permissions; then powermail's own migration runs for the rest.
 *
 * No #[UpgradeWizard] attribute here: the service keeps powermail's identifier.
 */
class PowermailPluginUpdater extends \In2code\Powermail\Update\PowermailPluginUpdater
{
    public const TARGET_CTYPE = 'powermailmailapproval_list';

    public function getTitle(): string
    {
        return parent::getTitle() . ' (Pi2 → powermail_mailapproval list plugin)';
    }

    public function updateNecessary(): bool
    {
        return $this->countPi2ContentElements() > 0 || $this->findPi2Groups() !== [] || parent::updateNecessary();
    }

    public function executeUpdate(): bool
    {
        $this->migratePi2ContentElements();
        $this->migratePi2GroupPermissions();
        return parent::executeUpdate();
    }

    private function countPi2ContentElements(): int
    {
        $queryBuilder = $this->getContentQueryBuilder();
        return (int)$queryBuilder->count('uid')
            ->from('tt_content')
            ->where($this->getPi2Constraint($queryBuilder))
            ->executeQuery()
            ->fetchOne();
    }

    private function migratePi2ContentElements(): void
    {
        $queryBuilder = $this->getContentQueryBuilder();
        $queryBuilder->update('tt_content')
            ->set('CType', self::TARGET_CTYPE)
            ->set('list_type', '')
            ->where($this->getPi2Constraint($queryBuilder))
            ->executeStatement();
    }

    private function getContentQueryBuilder(): \TYPO3\CMS\Core\Database\Query\QueryBuilder
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('tt_content');
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        return $queryBuilder;
    }

    private function getPi2Constraint(\TYPO3\CMS\Core\Database\Query\QueryBuilder $queryBuilder): string
    {
        return (string)$queryBuilder->expr()->or(
            $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('powermail_pi2')),
            $queryBuilder->expr()->and(
                $queryBuilder->expr()->eq('CType', $queryBuilder->createNamedParameter('list')),
                $queryBuilder->expr()->eq('list_type', $queryBuilder->createNamedParameter('powermail_pi2'))
            )
        );
    }

    /**
     * Groups with "tt_content:CType:powermail_pi2" or "tt_content:list_type:powermail_pi2" (optionally ":ALLOW")
     */
    private function findPi2Groups(): array
    {
        $queryBuilder = GeneralUtility::makeInstance(ConnectionPool::class)->getQueryBuilderForTable('be_groups');
        $queryBuilder->getRestrictions()->removeAll();
        $rows = $queryBuilder->select('uid', 'explicit_allowdeny')
            ->from('be_groups')
            ->where($queryBuilder->expr()->like(
                'explicit_allowdeny',
                $queryBuilder->createNamedParameter('%:powermail_pi2%')
            ))
            ->executeQuery()
            ->fetchAllAssociative();
        return array_filter($rows, fn(array $row): bool => $this->replacePi2Permission((string)$row['explicit_allowdeny']) !== $row['explicit_allowdeny']);
    }

    private function migratePi2GroupPermissions(): void
    {
        $connection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('be_groups');
        foreach ($this->findPi2Groups() as $row) {
            $connection->update(
                'be_groups',
                ['explicit_allowdeny' => $this->replacePi2Permission((string)$row['explicit_allowdeny'])],
                ['uid' => (int)$row['uid']],
                ['explicit_allowdeny' => Connection::PARAM_STR]
            );
        }
    }

    private function replacePi2Permission(string $explicitAllowDeny): string
    {
        $items = [];
        foreach (GeneralUtility::trimExplode(',', $explicitAllowDeny, true) as $item) {
            $items[] = preg_replace(
                '/^tt_content:(?:CType|list_type):powermail_pi2(:ALLOW)?$/',
                'tt_content:CType:' . self::TARGET_CTYPE . '$1',
                $item
            );
        }
        return implode(',', array_unique($items));
    }
}
