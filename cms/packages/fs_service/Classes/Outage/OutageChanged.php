<?php

declare(strict_types=1);

namespace Falkensund\FsService\Outage;

use TYPO3\CMS\Core\Attribute\WebhookMessage;
use TYPO3\CMS\Core\Messaging\WebhookMessageInterface;

/**
 * Sent to all webhooks configured in the backend, for example the voice portal of the hotline.
 */
#[WebhookMessage(identifier: 'falkensund/outage-changed', description: 'fs_service.messages:webhook.outage')]
final readonly class OutageChanged implements WebhookMessageInterface
{
    public function __construct(
        private int $uid,
        private string $title,
        private string $commodity,
        private string $state,
        private int $startsAt,
        private int $expectedEnd,
    ) {}

    /**
     * @return array<string, int|string|null>
     */
    public function jsonSerialize(): array
    {
        return [
            'id' => $this->uid,
            'title' => $this->title,
            'commodity' => $this->commodity,
            'state' => $this->state,
            'startsAt' => date(DATE_ATOM, $this->startsAt),
            'expectedEnd' => $this->expectedEnd > 0 ? date(DATE_ATOM, $this->expectedEnd) : null,
        ];
    }
}
