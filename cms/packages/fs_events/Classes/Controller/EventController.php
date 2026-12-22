<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Controller;

use Falkensund\FsCore\Cache\FrontendCache;
use Falkensund\FsCore\Mvc\JsonController;
use Falkensund\FsEvents\Calendar\IcsBuilder;
use Falkensund\FsEvents\Domain\EventDemand;
use Falkensund\FsEvents\Domain\Model\Event;
use Falkensund\FsEvents\Domain\Repository\EventRepository;
use Falkensund\FsEvents\Registration\Occupancy;
use Falkensund\FsEvents\Registration\RegistrationException;
use Falkensund\FsEvents\Registration\RegistrationRepository;
use Falkensund\FsEvents\Registration\RegistrationRequest;
use Falkensund\FsEvents\Registration\RegistrationService;
use Falkensund\FsEvents\Seo\EventTitleProvider;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\MetaTag\MetaTagManagerRegistry;
use TYPO3\CMS\Core\Pagination\ArrayPaginator;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Extbase\Attribute\RateLimit;
use TYPO3\CMS\Extbase\Mvc\Controller\MvcPropertyMappingConfigurationService;

final class EventController extends JsonController
{
    public function __construct(
        private readonly EventRepository $events,
        private readonly EventPresenter $presenter,
        private readonly RegistrationRepository $registrations,
        private readonly RegistrationService $registrationService,
        private readonly FrontendCache $cache,
        private readonly Context $context,
        private readonly EventTitleProvider $titleProvider,
        private readonly MetaTagManagerRegistry $metaTags,
        private readonly MvcPropertyMappingConfigurationService $trustedProperties,
        private readonly IcsBuilder $icsBuilder,
    ) {}

    public function listAction(int $category = 0, string $month = '', int $page = 1): ResponseInterface
    {
        try {
            $demand = EventDemand::fromArguments($category, $month);
        } catch (\InvalidArgumentException) {
            $this->notFound('Invalid month');
        }
        /** @var list<Event> $upcoming */
        $upcoming = $this->events->findUpcoming()->toArray();
        /** @var list<Event> $events */
        $events = $category === 0 && $month === '' ? $upcoming : $this->events->findUpcoming($demand)->toArray();
        $filters = $this->filters($upcoming, $category, $month);
        if (($category > 0 && !array_any($filters['categories'], static fn(array $item): bool => $item['active']))
            || ($month !== '' && !array_any($filters['months'], static fn(array $item): bool => $item['active']))
        ) {
            $this->notFound('Filter without events');
        }
        $paginator = new ArrayPaginator($events, max(1, $page), max(1, (int)($this->settings['itemsPerPage'] ?? 12)));
        $pages = max(1, $paginator->getNumberOfPages());
        if ($page < 1 || $page > $pages) {
            $this->notFound('Page out of range');
        }
        /** @var list<Event> $visible */
        $visible = array_values([...$paginator->getPaginatedItems()]);
        $this->cacheUntilNextChange($upcoming);

        return $this->json([
            'view' => 'list',
            'items' => $this->teasers($visible),
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'pages' => $pages,
                'total' => count($events),
                'previous' => $page > 1 ? $this->listUrl($category, $month, $page - 1) : null,
                'next' => $page < $pages ? $this->listUrl($category, $month, $page + 1) : null,
            ],
        ]);
    }

    public function teaserAction(): ResponseInterface
    {
        $category = (int)($this->settings['category'] ?? 0);
        /** @var list<Event> $events */
        $events = $this->events->findUpcoming(new EventDemand($category), max(1, min(12, (int)($this->settings['limit'] ?? 3))))->toArray();
        $this->cacheUntilNextChange($events);
        return $this->json([
            'items' => $this->teasers($events),
            'listUrl' => $this->listUrl(),
        ]);
    }

    public function showAction(int $event = 0): ResponseInterface
    {
        $model = $this->events->findOneOnThisSite($event);
        if ($model === null) {
            $this->notFound('Unknown event');
        }
        $this->titleProvider->setTitle($model->getTitle());
        $this->metaTags->getManagerForProperty('description')->addProperty('description', $model->getTeaser(), [], true);
        $this->cacheUntilNextChange([$model]);
        $occupancy = $this->occupancies([$model])[$model->getUid()] ?? null;
        $url = $this->detailUrl($model);
        $data = $this->presenter->detail($model, $occupancy, $url, $this->now(), $this->contentObject());
        return $this->json([
            'view' => 'detail',
            'listUrl' => $this->listUrl(),
            'event' => $data + [
                'calendarUrl' => $this->uriBuilder->reset()->uriFor('calendar', ['event' => $model->getUid()]),
                'form' => in_array($data['registration']['state'] ?? '', ['open', 'waitlist'], true) ? $this->form($model) : null,
            ],
        ]);
    }

    /**
     * Uncached. Answers with a bare JSON document instead of the surrounding page.
     */
    #[RateLimit(limit: 10, interval: '15 minutes')]
    public function registerAction(int $event, RegistrationRequest $registration): ResponseInterface
    {
        $model = $this->events->findOneOnThisSite($event);
        if ($model === null || $this->context->getPropertyFromAspect('workspace', 'id') > 0) {
            $this->notFound('Unknown event');
        }
        $site = $this->request->getAttribute('site');
        $language = $this->request->getAttribute('language');
        assert($site instanceof Site && $language instanceof SiteLanguage);
        try {
            $this->registrationService->register((int)$model->getUid(), $registration, $site->getIdentifier(), $language->getLanguageId());
        } catch (RegistrationException $exception) {
            return $this->json(['status' => $exception->reason], 409);
        }
        $this->bare(['status' => 'check-mail'], 202);
    }

    public function calendarAction(int $event = 0): ResponseInterface
    {
        $model = $this->events->findOneOnThisSite($event);
        if ($model === null) {
            $this->notFound('Unknown event');
        }
        $site = $this->request->getAttribute('site');
        assert($site instanceof Site);
        $ics = $this->icsBuilder->build(
            [
                'uid' => $model->getUid(),
                'tstamp' => $this->now()->getTimestamp(),
                'starts_at' => $model->getStartsAt()->getTimestamp(),
                'ends_at' => $model->getEndsAt()->getTimestamp(),
                'title' => $model->getTitle(),
                'teaser' => $model->getTeaser(),
                'state' => $model->isCancelled() ? 'cancelled' : 'scheduled',
            ],
            $site->getIdentifier(),
            trim($model->getLocation()?->getName() . ', ' . $model->getLocation()?->getAddress(), ', '),
            $this->uriBuilder->reset()->setCreateAbsoluteUri(true)->uriFor('show', ['event' => $model->getUid()])
        );
        $this->propagate($this->responseFactory->createResponse()
            ->withHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->withHeader('Content-Disposition', 'attachment; filename="' . ($model->getSlug() ?: 'event') . '.ics"')
            ->withBody($this->streamFactory->createStream($ics)));
    }

    /**
     * Everything the frontend needs to post the form, including Extbase's signed list of allowed fields.
     *
     * @return array<string, mixed>
     */
    private function form(Event $event): array
    {
        $prefix = 'tx_fsevents_calendar';
        $fields = ['firstName', 'lastName', 'email', 'seats', 'note', 'privacyAccepted'];
        return [
            'action' => $this->uriBuilder->reset()->uriFor('register', ['event' => $event->getUid()]),
            'fieldPrefix' => $prefix . '[registration]',
            'hidden' => [
                $prefix . '[__trustedProperties]' => $this->trustedProperties->generateTrustedPropertiesToken(
                    array_map(static fn(string $field): string => $prefix . '[registration][' . $field . ']', $fields),
                    $prefix
                ),
            ],
        ];
    }

    /**
     * @param list<Event> $events
     * @return list<array<string, mixed>>
     */
    private function teasers(array $events): array
    {
        $occupancies = $this->occupancies($events);
        return array_map(
            fn(Event $event): array => $this->presenter->teaser($event, $occupancies[$event->getUid()] ?? null, $this->detailUrl($event), $this->now()),
            $events
        );
    }

    /**
     * @param list<Event> $events
     * @return array<int, Occupancy>
     */
    private function occupancies(array $events): array
    {
        $capacities = [];
        foreach ($events as $event) {
            if ($event->hasRegistration()) {
                $capacities[(int)$event->getUid()] = $event->getCapacity();
            }
        }
        return $this->registrations->occupancies($capacities, $this->now()->getTimestamp());
    }

    /**
     * @param list<Event> $events
     * @return array{categories: list<array<string, mixed>>, months: list<array<string, mixed>>, resetUrl: string}
     */
    private function filters(array $events, int $activeCategory, string $activeMonth): array
    {
        $categories = $months = [];
        foreach ($events as $event) {
            foreach ($event->getCategories() as $category) {
                $uid = (int)$category->getUid();
                $categories[$uid] ??= ['id' => $uid, 'title' => $category->getTitle(), 'active' => $uid === $activeCategory, 'url' => $this->listUrl($uid)];
            }
            $month = $event->getStartsAt()->setTimezone(new \DateTimeZone(date_default_timezone_get()))->format('Y-m');
            $months[$month] ??= ['value' => $month, 'active' => $month === $activeMonth, 'url' => $this->listUrl(0, $month)];
        }
        return ['categories' => array_values($categories), 'months' => array_values($months), 'resetUrl' => $this->listUrl()];
    }

    /**
     * @param list<Event> $events
     */
    private function cacheUntilNextChange(array $events): void
    {
        $this->cache->tagTable($this->request, 'tx_fsevents_event');
        $moments = [];
        $uids = [];
        foreach ($events as $event) {
            $uids[] = (int)$event->getUid();
            $this->cache->tagRecord($this->request, 'tx_fsevents_event', (int)$event->getUid());
            $moments[] = $event->getEndsAt();
            $moments[] = $event->getRegistrationClosesAt();
        }
        $moments[] = $this->registrations->nextExpiry($uids, $this->now()->getTimestamp());
        $this->cache->expireAt($this->request, ...$moments);
    }

    private function detailUrl(Event $event): string
    {
        $builder = $this->uriBuilder->reset();
        $listPid = (int)($this->settings['listPid'] ?? 0);
        if ($listPid > 0) {
            $builder->setTargetPageUid($listPid);
        }
        return $builder->uriFor('show', ['event' => $event->getUid()], 'Event', 'FsEvents', 'Calendar');
    }

    private function listUrl(int $category = 0, string $month = '', int $page = 1): string
    {
        $builder = $this->uriBuilder->reset();
        $listPid = (int)($this->settings['listPid'] ?? 0);
        if ($listPid > 0) {
            $builder->setTargetPageUid($listPid);
        }
        $arguments = array_filter(['category' => $category, 'month' => $month, 'page' => $page > 1 ? $page : 0]);
        return $arguments === [] ? $builder->build() : $builder->uriFor('list', $arguments, 'Event', 'FsEvents', 'Calendar');
    }

    private function now(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('@' . $this->context->getPropertyFromAspect('date', 'timestamp'));
    }
}
