<?php

declare(strict_types=1);

namespace Falkensund\FsService\Controller\Backend;

use Falkensund\FsService\Outage\OutageRepository;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Type\ContextualFeedbackSeverity;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\StringUtility;

/**
 * Two clicks instead of a record form. All changes go through DataHandler and thus through the permissions
 * of the user, the history, the webhooks and the cache.
 */
#[AsController]
final readonly class OutageModuleController
{
    private const MODULE = 'fs_service_outages';

    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private ComponentFactory $components,
        private IconFactory $icons,
        private UriBuilder $uriBuilder,
        private OutageRepository $outages,
        private SiteFinder $siteFinder,
    ) {}

    public function overviewAction(ServerRequestInterface $request): ResponseInterface
    {
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle($this->label('title'));
        $returnUrl = (string)$this->uriBuilder->buildUriFromRoute(self::MODULE);
        foreach ($this->storagePages() as $pid => $siteTitle) {
            $view->addButtonToButtonBar($this->components->createLinkButton()
                ->setHref((string)$this->uriBuilder->buildUriFromRoute('record_edit', [
                    'edit' => [OutageRepository::TABLE => [$pid => 'new']],
                    'defVals' => [OutageRepository::TABLE => ['starts_at' => time()]],
                    'returnUrl' => $returnUrl,
                ]))
                ->setTitle($this->label('create'))
                ->setShowLabelText(true)
                ->setIcon($this->icons->getIcon('actions-plus', IconSize::SMALL)));
        }
        $readable = fn(array $outage): bool => $this->pageAccess((int)$outage['pid'], Permission::PAGE_SHOW);
        $view->assignMultiple([
            'current' => array_values(array_filter([...$this->outages->findCurrent(), ...$this->outages->findPlanned()], $readable)),
            'resolved' => array_values(array_filter($this->outages->findResolvedSince(time() - 7 * 86400), $readable)),
            'returnUrl' => $returnUrl,
            'now' => time(),
        ]);
        return $view->renderResponse('OutageModule/Overview');
    }

    public function updateAction(ServerRequestInterface $request): ResponseInterface
    {
        $body = (array)$request->getParsedBody();
        $uid = (int)($body['outage'] ?? 0);
        $outage = $uid > 0 ? BackendUtility::getRecord(OutageRepository::TABLE, $uid) : null;
        $view = $this->moduleTemplateFactory->create($request);
        $data = [];
        if (in_array($body['state'] ?? '', ['working', 'resolved'], true)) {
            $data[OutageRepository::TABLE][$uid]['state'] = $body['state'];
        }
        $message = trim((string)($body['message'] ?? ''));
        if ($message !== '' && $outage !== null) {
            $newId = StringUtility::getUniqueId('NEW');
            $data['tx_fsservice_outage_update'][$newId] = ['pid' => (int)$outage['pid'], 'happened_at' => time(), 'message' => $message];
            $data[OutageRepository::TABLE][$uid]['updates'] = implode(',', [...$this->outages->findUpdateIds($uid), $newId]);
        }
        $saved = false;
        if ($outage !== null && $data !== []) {
            $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
            $dataHandler->start($data, []);
            $dataHandler->process_datamap();
            $saved = $dataHandler->errorLog === [];
        }
        $view->addFlashMessage(
            $this->label($saved ? 'saved' : 'failed'),
            '',
            $saved ? ContextualFeedbackSeverity::OK : ContextualFeedbackSeverity::ERROR
        );
        return new RedirectResponse($this->uriBuilder->buildUriFromRoute(self::MODULE), 303);
    }

    /**
     * @return array<int, string> storage page => website, only where the user may create content
     */
    private function storagePages(): array
    {
        $pages = [];
        foreach ($this->siteFinder->getAllSites() as $site) {
            $pid = (int)$site->getSettings()->get('falkensund.service.storagePid', 0);
            if ($pid > 0 && $this->pageAccess($pid, Permission::CONTENT_EDIT)) {
                $pages[$pid] = $site->getIdentifier();
            }
        }
        return $pages;
    }

    private function pageAccess(int $pid, int $permission): bool
    {
        $user = $GLOBALS['BE_USER'];
        assert($user instanceof BackendUserAuthentication);
        return is_array(BackendUtility::readPageAccess($pid, $user->getPagePermsClause($permission)));
    }

    private function label(string $key): string
    {
        $languageService = $GLOBALS['LANG'];
        assert($languageService instanceof LanguageService);
        return $languageService->sL('fs_service.module:' . $key);
    }
}
