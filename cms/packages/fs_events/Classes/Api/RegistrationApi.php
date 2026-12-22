<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Api;

use Falkensund\FsCore\Api\ApiProblem;
use Falkensund\FsCore\Api\ApiRequest;
use Falkensund\FsCore\Api\ApiRoute;
use Falkensund\FsEvents\Registration\Registration;
use Falkensund\FsEvents\Registration\RegistrationException;
use Falkensund\FsEvents\Registration\RegistrationService;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Domain\Repository\PageRepository;

/**
 * Self service behind the link in the mail. GET never changes anything, because mail scanners follow links.
 */
final readonly class RegistrationApi
{
    private const TOKEN = ['token' => '[1-9]\d{0,9}-[0-9a-f]{64}'];

    public function __construct(
        private RegistrationService $service,
        private ConnectionPool $connectionPool,
        private PageRepository $pageRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('event-registrations/{token}', set: 'falkensund/events', requirements: self::TOKEN, rateLimit: 60)]
    public function show(ApiRequest $request): array
    {
        return $this->guarded(fn(): Registration => $this->service->resolve($request->attributes['token']), $request);
    }

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('event-registrations/{token}/confirm', set: 'falkensund/events', methods: ['POST'], requirements: self::TOKEN, rateLimit: 20)]
    public function confirm(ApiRequest $request): array
    {
        return $this->guarded(fn(): Registration => $this->service->confirm($request->attributes['token']), $request);
    }

    /**
     * @return array<string, mixed>
     */
    #[ApiRoute('event-registrations/{token}/cancel', set: 'falkensund/events', methods: ['POST'], requirements: self::TOKEN, rateLimit: 20)]
    public function cancel(ApiRequest $request): array
    {
        return $this->guarded(fn(): Registration => $this->service->cancel($request->attributes['token']), $request);
    }

    /**
     * @param \Closure(): Registration $action
     * @return array<string, mixed>
     */
    private function guarded(\Closure $action, ApiRequest $request): array
    {
        try {
            // The link belongs to one website: checked before anything is changed.
            if ($this->service->resolve($request->attributes['token'])->site !== $request->site->getIdentifier()) {
                throw new RegistrationException(RegistrationException::UNKNOWN);
            }
            $registration = $action();
        } catch (RegistrationException $exception) {
            throw $exception->reason === RegistrationException::UNKNOWN
                ? ApiProblem::notFound('Unknown registration.')
                : new ApiProblem(409, $exception->reason);
        }
        $event = $this->connectionPool->getConnectionForTable('tx_fsevents_event')
            ->select(['*'], 'tx_fsevents_event', ['uid' => $registration->event])->fetchAssociative() ?: [];
        $event = $event === [] ? [] : ($this->pageRepository->getLanguageOverlay('tx_fsevents_event', $event) ?? $event);
        return [
            'status' => $registration->isOverdue(time()) ? 'expired' : $registration->status->value,
            'seats' => $registration->seats,
            'event' => $event === [] ? null : [
                'title' => $event['title'],
                'startsAt' => date(DATE_ATOM, (int)$event['starts_at']),
                'endsAt' => date(DATE_ATOM, (int)$event['ends_at']),
                'cancelled' => $event['state'] === 'cancelled',
            ],
        ];
    }
}
