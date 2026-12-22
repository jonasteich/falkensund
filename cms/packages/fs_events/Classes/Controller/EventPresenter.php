<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Controller;

use Falkensund\FsCore\Serializer\FileSerializer;
use Falkensund\FsEvents\Domain\Model\Event;
use Falkensund\FsEvents\Registration\Occupancy;
use TYPO3\CMS\Extbase\Domain\Model\Category;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;

/**
 * JSON shape of an event.
 */
final readonly class EventPresenter
{
    public function __construct(private FileSerializer $files) {}

    /**
     * @return array<string, mixed>
     */
    public function teaser(Event $event, ?Occupancy $occupancy, string $url, \DateTimeInterface $now): array
    {
        $image = $event->getImage()?->getOriginalResource();
        return [
            'id' => $event->getUid(),
            'title' => $event->getTitle(),
            'teaser' => $event->getTeaser(),
            'url' => $url,
            'startsAt' => $event->getStartsAt()->format(DATE_ATOM),
            'endsAt' => $event->getEndsAt()->format(DATE_ATOM),
            'cancelled' => $event->isCancelled(),
            'location' => $event->getLocation() === null ? null : [
                'name' => $event->getLocation()->getName(),
                'address' => $event->getLocation()->getAddress(),
            ],
            'price' => $event->getPrice(),
            'image' => $image === null ? null : $this->files->serialize($image),
            'categories' => array_map(
                static fn(Category $category): array => ['id' => $category->getUid(), 'title' => $category->getTitle()],
                $event->getCategories()->toArray()
            ),
            'registration' => $event->hasRegistration() && $occupancy !== null ? $this->registration($event, $occupancy, $now) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(Event $event, ?Occupancy $occupancy, string $url, \DateTimeInterface $now, ContentObjectRenderer $cObj): array
    {
        return $this->teaser($event, $occupancy, $url, $now) + [
            'description' => $event->getDescription() === '' ? '' : $cObj->parseFunc($event->getDescription(), null, '< lib.parseFunc_RTE'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function registration(Event $event, Occupancy $occupancy, \DateTimeInterface $now): array
    {
        $open = $event->isRegistrationOpen($now);
        $direct = $occupancy->acceptsDirectly(1);
        return [
            'state' => match (true) {
                !$open => 'closed',
                $direct => 'open',
                $event->hasWaitlist() => 'waitlist',
                default => 'full',
            },
            'closesAt' => $event->getRegistrationClosesAt()->format(DATE_ATOM),
            'capacity' => $occupancy->capacity,
            'free' => $direct || $occupancy->isUnlimited() ? $occupancy->free() : 0,
            'maxSeats' => $event->getMaxSeats(),
        ];
    }
}
