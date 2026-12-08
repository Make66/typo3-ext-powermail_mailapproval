<?php
declare(strict_types=1);

namespace Taketool\PowermailMailapproval\Controller;

use In2code\Powermail\Domain\Repository\FieldRepository;
use In2code\Powermail\Domain\Repository\FormRepository;
use Psr\Http\Message\ResponseInterface;
use Taketool\PowermailMailapproval\Domain\Repository\MailRepository;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;

/**
 * Frontend list and detail view of approved powermail mails.
 *
 * Replaces powermail's Pi2 plugin (OutputController list/show), removed in powermail 13.
 * The FlexForm keeps Pi2's field names (settings.flexform.*), so migrated content
 * elements keep their configuration. Search, edit, delete and export are not supported.
 */
class OutputController extends ActionController
{
    public function __construct(
        private readonly MailRepository $mailRepository,
        private readonly FieldRepository $fieldRepository,
        private readonly FormRepository $formRepository,
        private readonly Context $context,
    ) {}

    /**
     * An element whose list view lives on another page (a detail-only element) redirects there:
     * it must not render a list with its own field settings (empty = all fields, incl. personal data)
     */
    public function listAction(): ResponseInterface
    {
        $flexform = $this->getFlexformSettings();
        $listPid = (int)($flexform['list']['pid'] ?? 0);
        if ($listPid > 0 && $listPid !== $this->getCurrentPageId()) {
            return $this->redirectToListPage($listPid);
        }
        $this->view->assignMultiple([
            'mails' => $this->mailRepository->findApprovedBySettings($flexform),
            'fields' => $this->getFields((string)($flexform['list']['fields'] ?? ''), $flexform),
        ]);
        $this->assignPids($flexform);
        return $this->htmlResponse();
    }

    /**
     * As in powermail's Pi2: details only for logged-in frontend users.
     * Everyone else, and unknown or unapproved entries, go to the list page.
     */
    public function showAction(int $mail = 0): ResponseInterface
    {
        $flexform = $this->getFlexformSettings();
        $record = $mail > 0 ? $this->mailRepository->findApprovedByUid($mail, $flexform) : null;
        if ($record === null || !$this->isDetailAllowed()) {
            return $this->redirectToListPage((int)($flexform['list']['pid'] ?? 0) ?: $this->getCurrentPageId());
        }
        $this->view->assignMultiple([
            'mail' => $record,
            'fields' => $this->getFields((string)($flexform['single']['fields'] ?? ''), $flexform),
        ]);
        $this->assignPids($flexform);
        return $this->htmlResponse();
    }

    private function getFlexformSettings(): array
    {
        return (array)($this->settings['flexform'] ?? []);
    }

    /**
     * Fields from a comma separated uid list, or all fields of the configured form
     */
    private function getFields(string $list, array $flexform): array
    {
        $uids = GeneralUtility::intExplode(',', $list, true);
        if ($uids === [] && (int)($flexform['main']['form'] ?? 0) > 0) {
            $uids = $this->formRepository->getFieldUidsFromForm((int)$flexform['main']['form']);
        }
        return $this->fieldRepository->findByUids($uids);
    }

    private function getCurrentPageId(): int
    {
        return (int)($this->request->getAttribute('routing')?->getPageId() ?? 0);
    }

    /**
     * Plain page link: drops the plugin arguments, so a detail request on the list page shows the list
     */
    private function redirectToListPage(int $pageId): ResponseInterface
    {
        $uri = $this->uriBuilder->reset()->setTargetPageUid($pageId)->setCreateAbsoluteUri(true)->build();
        return $this->redirectToUri($uri, 303);
    }

    private function assignPids(array $flexform): void
    {
        $currentPage = $this->getCurrentPageId();
        $this->view->assignMultiple([
            'singlePid' => (int)($flexform['single']['pid'] ?? 0) ?: $currentPage,
            'listPid' => (int)($flexform['list']['pid'] ?? 0) ?: $currentPage,
            'detailAllowed' => $this->isDetailAllowed(),
        ]);
    }

    private function isDetailAllowed(): bool
    {
        return (bool)$this->context->getPropertyFromAspect('frontend.user', 'isLoggedIn', false);
    }
}
