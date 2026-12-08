<?php
declare(strict_types=1);

namespace Taketool\PowermailMailapproval\Tca;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * itemsProcFunc for the field selectors of the list plugin: the fields of the form
 * chosen in settings.flexform.main.form (powermail 13 no longer ships Pi2's FieldSelectorUserFunc).
 */
final class FieldSelection
{
    public function __construct(private readonly ConnectionPool $connectionPool) {}

    public function addFieldsOfForm(array &$params): void
    {
        $formUid = $this->getFormUid($params['row']['pi_flexform'] ?? null);
        if ($formUid === 0) {
            return;
        }
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_powermail_domain_model_field');
        $rows = $queryBuilder
            ->select('f.uid', 'f.title', 'f.marker')
            ->from('tx_powermail_domain_model_field', 'f')
            ->join('f', 'tx_powermail_domain_model_page', 'p', 'f.page = p.uid')
            ->where(
                $queryBuilder->expr()->eq('p.form', $queryBuilder->createNamedParameter($formUid, Connection::PARAM_INT)),
                $queryBuilder->expr()->notIn('f.type', $queryBuilder->createNamedParameter(
                    ['submit', 'reset', 'captcha', 'html', 'content', 'text'],
                    Connection::PARAM_STR_ARRAY
                ))
            )
            ->orderBy('p.sorting')
            ->addOrderBy('f.sorting')
            ->executeQuery()
            ->fetchAllAssociative();
        foreach ($rows as $row) {
            $params['items'][] = ['label' => $row['title'] . ' {' . $row['marker'] . '}', 'value' => (int)$row['uid']];
        }
    }

    /**
     * The form engine passes the FlexForm as array; a group field value may be "1",
     * "tx_powermail_domain_model_form_1" or a list of record arrays
     */
    private function getFormUid(mixed $flexform): int
    {
        $value = is_array($flexform) ? ($flexform['data']['main']['lDEF']['settings.flexform.main.form']['vDEF'] ?? '') : '';
        if (is_array($value)) {
            $value = $value[0]['uid'] ?? ($value[0] ?? '');
        }
        return preg_match('/(\d+)$/', (string)$value, $m) ? (int)$m[1] : 0;
    }
}
