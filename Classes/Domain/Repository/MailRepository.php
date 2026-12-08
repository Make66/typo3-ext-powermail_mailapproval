<?php
declare(strict_types=1);

namespace Taketool\PowermailMailapproval\Domain\Repository;

use Taketool\PowermailMailapproval\Domain\Model\Mail;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * Approved powermail mails for the frontend list plugin.
 *
 * Replaces the list query of powermail's Pi2 plugin (removed in powermail 13),
 * reduced to the filters the plugin offers: form, storage page, age, limit.
 *
 * @extends Repository<Mail>
 */
class MailRepository extends Repository
{
    protected $defaultOrderings = ['crdate' => QueryInterface::ORDER_DESCENDING];

    /**
     * @param array $flexform settings.flexform of the plugin (main, list)
     */
    public function findApprovedBySettings(array $flexform): QueryResultInterface
    {
        $query = $this->createApprovedQuery($flexform);
        $limit = (int)($flexform['list']['limit'] ?? 0);
        if ($limit > 0) {
            $query->setLimit($limit);
        }
        return $query->execute();
    }

    /**
     * An approved mail from the configured form and storage page, or null
     */
    public function findApprovedByUid(int $uid, array $flexform): ?Mail
    {
        $query = $this->createApprovedQuery(['main' => $flexform['main'] ?? []], $uid);
        return $query->execute()->getFirst();
    }

    private function createApprovedQuery(array $flexform, int $uid = 0): QueryInterface
    {
        $query = $this->createQuery();
        $query->getQuerySettings()->setRespectStoragePage(false);
        $query->getQuerySettings()->setRespectSysLanguage(false);

        $constraints = [$query->equals('approved', 1)];
        if ($uid > 0) {
            $constraints[] = $query->equals('uid', $uid);
        }
        $form = (int)($flexform['main']['form'] ?? 0);
        if ($form > 0) {
            $constraints[] = $query->equals('form', $form);
        }
        $pid = (int)($flexform['main']['pid'] ?? 0);
        if ($pid > 0) {
            $constraints[] = $query->equals('pid', $pid);
        }
        $delta = (int)($flexform['list']['delta'] ?? 0);
        if ($delta > 0) {
            $constraints[] = $query->greaterThan('crdate', time() - $delta);
        }
        return $query->matching($query->logicalAnd(...$constraints));
    }
}
