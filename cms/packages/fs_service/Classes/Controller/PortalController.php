<?php

declare(strict_types=1);

namespace Falkensund\FsService\Controller;

use Falkensund\FsCore\Mvc\JsonController;
use Falkensund\FsService\Authorization\MeterOwnership;
use Falkensund\FsService\Domain\Model\Meter;
use Falkensund\FsService\Domain\Repository\MeterRepository;
use Falkensund\FsService\Meter\ReadingRejected;
use Falkensund\FsService\Meter\ReadingRequest;
use Falkensund\FsService\Meter\ReadingService;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Extbase\Attribute\Authorize;
use TYPO3\CMS\Extbase\Attribute\RateLimit;
use TYPO3\CMS\Extbase\Mvc\Controller\MvcPropertyMappingConfigurationService;

/**
 * Personal data: every action is uncached (see ext_localconf.php).
 */
final class PortalController extends JsonController
{
    private const PREFIX = 'tx_fsservice_portal';

    public function __construct(
        private readonly MeterRepository $meters,
        private readonly ReadingService $readings,
        private readonly Context $context,
        private readonly MvcPropertyMappingConfigurationService $trustedProperties,
    ) {}

    #[Authorize(requireLogin: true)]
    public function dashboardAction(): ResponseInterface
    {
        $userId = (int)$this->context->getPropertyFromAspect('frontend.user', 'id', 0);
        $user = $this->request->getAttribute('frontend.user');
        $meters = [];
        foreach ($this->meters->findByOwner($userId) as $meter) {
            $meters[] = [
                'id' => $meter->getUid(),
                'number' => $meter->getNumber(),
                'commodity' => $meter->getCommodity(),
                'address' => $meter->getAddress(),
                'readings' => $this->readings->history((int)$meter->getUid()),
                'form' => $this->form($meter),
            ];
        }
        return $this->json([
            'customer' => trim(($user->user['first_name'] ?? '') . ' ' . ($user->user['last_name'] ?? '')) ?: ($user->user['name'] ?? '') ?: ($user->user['username'] ?? ''),
            'meters' => $meters,
        ]);
    }

    #[Authorize(requireLogin: true)]
    #[Authorize(callback: [MeterOwnership::class, 'check'])]
    #[RateLimit(limit: 20, interval: '1 hour')]
    public function saveReadingAction(Meter $meter, ReadingRequest $reading): ResponseInterface
    {
        try {
            $result = $this->readings->submit((int)$meter->getUid(), (int)$meter->getPid(), (int)$reading->amount, $reading->readOn);
        } catch (ReadingRejected $exception) {
            return $this->json(['status' => 'invalid', 'errors' => [$exception->field => [$exception->reason]]], 422);
        }
        $this->bare(['status' => 'saved', 'readings' => $this->readings->history((int)$meter->getUid())] + $result, 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function form(Meter $meter): array
    {
        return [
            'action' => $this->uriBuilder->reset()->uriFor('saveReading', ['meter' => $meter->getUid()]),
            'fieldPrefix' => self::PREFIX . '[reading]',
            'hidden' => [
                self::PREFIX . '[__trustedProperties]' => $this->trustedProperties->generateTrustedPropertiesToken(
                    [self::PREFIX . '[reading][amount]', self::PREFIX . '[reading][readOn]'],
                    self::PREFIX
                ),
            ],
        ];
    }
}
