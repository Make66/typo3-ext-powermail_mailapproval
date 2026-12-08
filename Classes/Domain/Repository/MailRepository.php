<?php
declare(strict_types=1);

namespace Taketool\PowermailMailapproval\Domain\Repository;

use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;

/**
 * MailRepository
 *
 * Replaces powermail's MailRepository (alias in Services.yaml) so that the
 * frontend list (Pi2) and export only show approved entries.
 * The class name maps the repository to our Mail model, which has the
 * "approved" property.
 */
class MailRepository extends \In2code\Powermail\Domain\Repository\MailRepository
{
    public function findListBySettings(array $settings, array $piVars): QueryResultInterface
    {
        $query = parent::findListBySettings($settings, $piVars)->getQuery();
        $query->matching(
            $query->logicalAnd(
                $query->getConstraint(),
                $query->equals('approved', 1)
            )
        );
        return $query->execute();
    }
}
