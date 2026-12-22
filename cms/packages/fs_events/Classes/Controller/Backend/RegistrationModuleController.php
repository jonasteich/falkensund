<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Controller\Backend;

use Falkensund\FsEvents\Registration\RegistrationRepository;
use Falkensund\FsEvents\Registration\RegistrationService;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamFactoryInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\ComponentFactory;
use TYPO3\CMS\Backend\Template\ModuleTemplateFactory;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Type\Bitmask\Permission;
use TYPO3\CMS\Core\Utility\CsvUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Shows personal data, therefore every action checks table permission and page access of the event itself.
 */
#[AsController]
final readonly class RegistrationModuleController
{
    private const MODULE = 'fs_events_registrations';

    public function __construct(
        private ModuleTemplateFactory $moduleTemplateFactory,
        private ComponentFactory $components,
        private IconFactory $icons,
        private UriBuilder $uriBuilder,
        private ConnectionPool $connectionPool,
        private RegistrationRepository $registrations,
        private RegistrationService $service,
        private Context $context,
        private ResponseFactoryInterface $responseFactory,
        private StreamFactoryInterface $streamFactory,
    ) {}

    public function overviewAction(ServerRequestInterface $request): ResponseInterface
    {
        $includePast = (bool)($request->getQueryParams()['past'] ?? false);
        $events = array_values(array_filter($this->findEvents($includePast), $this->mayRead(...)));
        $capacities = [];
        foreach ($events as $event) {
            $capacities[(int)$event['uid']] = (int)$event['capacity'];
        }
        $occupancies = $this->registrations->occupancies($capacities, $this->now());

        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle($this->label('title'));
        $view->addButtonToButtonBar($this->components->createLinkButton()
            ->setHref((string)$this->uriBuilder->buildUriFromRoute(self::MODULE, $includePast ? [] : ['past' => 1]))
            ->setTitle($this->label($includePast ? 'upcoming' : 'past'))
            ->setShowLabelText(true)
            ->setIcon($this->icons->getIcon('actions-calendar', IconSize::SMALL)));
        $view->assign('events', array_map(static fn(array $event): array => $event + [
            'occupancy' => $occupancies[(int)$event['uid']],
            'percent' => (int)$event['capacity'] > 0 ? min(100, (int)round($occupancies[(int)$event['uid']]->occupied / (int)$event['capacity'] * 100)) : 0,
        ], $events));
        return $view->renderResponse('EventModule/Overview');
    }

    public function eventAction(ServerRequestInterface $request): ResponseInterface
    {
        $event = $this->requireEvent((int)($request->getQueryParams()['event'] ?? 0));
        if ($event === null) {
            return $this->responseFactory->createResponse(403);
        }
        $view = $this->moduleTemplateFactory->create($request);
        $view->setTitle($this->label('title'), (string)$event['title']);
        $view->addButtonToButtonBar($this->components->createBackButton($this->uriBuilder->buildUriFromRoute(self::MODULE)));
        $view->addButtonToButtonBar($this->components->createLinkButton()
            ->setHref((string)$this->uriBuilder->buildUriFromRoute(self::MODULE . '.export', ['event' => $event['uid']]))
            ->setTitle($this->label('export'))
            ->setShowLabelText(true)
            ->setIcon($this->icons->getIcon('actions-download', IconSize::SMALL)), ButtonBar::BUTTON_POSITION_LEFT, 2);
        $view->assignMultiple([
            'event' => $event,
            'occupancy' => $this->registrations->occupancy((int)$event['uid'], (int)$event['capacity'], $this->now()),
            'registrations' => $this->registrations->findByEvent((int)$event['uid']),
            'mayEdit' => $this->mayEdit($event),
        ]);
        return $view->renderResponse('EventModule/Event');
    }

    public function exportAction(ServerRequestInterface $request): ResponseInterface
    {
        $event = $this->requireEvent((int)($request->getQueryParams()['event'] ?? 0));
        if ($event === null) {
            return $this->responseFactory->createResponse(403);
        }
        // CsvUtility neutralises cells that spreadsheets would run as formulas.
        $lines = [CsvUtility::csvValues(['Status', 'Plätze', 'Vorname', 'Nachname', 'E-Mail', 'Angemeldet'], ';')];
        foreach ($this->registrations->findByEvent((int)$event['uid']) as $registration) {
            $lines[] = CsvUtility::csvValues([
                $this->sL('fs_events.messages:registration.status.' . $registration->status->value),
                (string)$registration->seats,
                $registration->firstName,
                $registration->lastName,
                $registration->email,
                date('d.m.Y H:i', $registration->createdAt),
            ], ';');
        }
        return $this->responseFactory->createResponse()
            ->withHeader('Content-Type', 'text/csv; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="anmeldungen-' . (int)$event['uid'] . '.csv"')
            ->withHeader('Cache-Control', 'private, no-store')
            ->withBody($this->streamFactory->createStream("\u{FEFF}" . implode("\r\n", $lines) . "\r\n"));
    }

    public function cancelAction(ServerRequestInterface $request): ResponseInterface
    {
        $body = (array)$request->getParsedBody();
        $registration = $this->registrations->find((int)($body['registration'] ?? 0));
        $event = $registration === null ? null : $this->requireEvent($registration->event);
        if ($registration === null || $event === null || !$this->mayEdit($event)) {
            return $this->responseFactory->createResponse(403);
        }
        $this->service->cancelRegistration($registration);
        $this->moduleTemplateFactory->create($request)->addFlashMessage($this->label('cancelled'));
        return new RedirectResponse($this->uriBuilder->buildUriFromRoute(self::MODULE . '.event', ['event' => $event['uid']]), 303);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function findEvents(bool $includePast): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('tx_fsevents_event');
        $queryBuilder->getRestrictions()->removeAll()->add(GeneralUtility::makeInstance(DeletedRestriction::class));
        $queryBuilder->select('*')->from('tx_fsevents_event')->where(
            $queryBuilder->expr()->eq('sys_language_uid', 0),
            $queryBuilder->expr()->eq('t3ver_wsid', 0),
            $queryBuilder->expr()->eq('registration_enabled', 1),
        )->orderBy('starts_at', $includePast ? 'DESC' : 'ASC')->setMaxResults(200);
        if (!$includePast) {
            $queryBuilder->andWhere($queryBuilder->expr()->gt('ends_at', $queryBuilder->createNamedParameter($this->now(), Connection::PARAM_INT)));
        }
        return $queryBuilder->executeQuery()->fetchAllAssociative();
    }

    /**
     * @return array<string, mixed>|null null when missing or not accessible
     */
    private function requireEvent(int $uid): ?array
    {
        $event = $uid > 0 ? BackendUtility::getRecord('tx_fsevents_event', $uid) : null;
        return $event !== null && $this->mayRead($event) ? $event : null;
    }

    /**
     * @param array<string, mixed> $event
     */
    private function mayRead(array $event): bool
    {
        $user = $this->user();
        return $user->check('tables_select', 'tx_fsevents_event')
            && $user->check('tables_select', RegistrationRepository::TABLE)
            && is_array(BackendUtility::readPageAccess((int)$event['pid'], $user->getPagePermsClause(Permission::PAGE_SHOW)));
    }

    /**
     * @param array<string, mixed> $event
     */
    private function mayEdit(array $event): bool
    {
        $page = BackendUtility::readPageAccess((int)$event['pid'], $this->user()->getPagePermsClause(Permission::CONTENT_EDIT));
        return $this->user()->check('tables_modify', 'tx_fsevents_event') && is_array($page);
    }

    private function now(): int
    {
        return (int)$this->context->getPropertyFromAspect('date', 'timestamp');
    }

    private function label(string $key): string
    {
        return $this->sL('fs_events.module:' . $key);
    }

    private function sL(string $key): string
    {
        $languageService = $GLOBALS['LANG'];
        assert($languageService instanceof LanguageService);
        return $languageService->sL($key);
    }

    private function user(): BackendUserAuthentication
    {
        $user = $GLOBALS['BE_USER'];
        assert($user instanceof BackendUserAuthentication);
        return $user;
    }
}
