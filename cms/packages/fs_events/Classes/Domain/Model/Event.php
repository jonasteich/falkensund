<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Domain\Model;

use TYPO3\CMS\Extbase\Attribute\ORM\Lazy;
use TYPO3\CMS\Extbase\Domain\Model\Category;
use TYPO3\CMS\Extbase\Domain\Model\FileReference;
use TYPO3\CMS\Extbase\DomainObject\AbstractEntity;
use TYPO3\CMS\Extbase\Persistence\ObjectStorage;

class Event extends AbstractEntity
{
    protected string $title = '';
    protected string $slug = '';
    protected string $state = 'scheduled';
    protected string $teaser = '';
    protected string $description = '';
    protected ?FileReference $image = null;
    protected ?\DateTimeImmutable $startsAt = null;
    protected ?\DateTimeImmutable $endsAt = null;
    protected ?Location $location = null;
    protected string $price = '';
    protected bool $registrationEnabled = false;
    protected int $capacity = 0;
    protected int $maxSeats = 4;
    protected bool $waitlist = true;
    protected ?\DateTimeImmutable $registrationDeadline = null;

    /** @var ObjectStorage<Category> */
    #[Lazy]
    protected ObjectStorage $categories;

    public function __construct()
    {
        $this->initializeObject();
    }

    public function initializeObject(): void
    {
        $this->categories ??= new ObjectStorage();
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function isCancelled(): bool
    {
        return $this->state === 'cancelled';
    }

    public function getTeaser(): string
    {
        return $this->teaser;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function getImage(): ?FileReference
    {
        return $this->image;
    }

    public function getStartsAt(): \DateTimeImmutable
    {
        return $this->startsAt ?? new \DateTimeImmutable('@0');
    }

    public function getEndsAt(): \DateTimeImmutable
    {
        return $this->endsAt ?? $this->getStartsAt();
    }

    public function getLocation(): ?Location
    {
        return $this->location;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function getCapacity(): int
    {
        return $this->capacity;
    }

    public function getMaxSeats(): int
    {
        return max(1, $this->maxSeats);
    }

    public function hasWaitlist(): bool
    {
        return $this->waitlist;
    }

    /**
     * @return ObjectStorage<Category>
     */
    public function getCategories(): ObjectStorage
    {
        return $this->categories;
    }

    public function getRegistrationClosesAt(): \DateTimeImmutable
    {
        return $this->registrationDeadline === null || $this->registrationDeadline->getTimestamp() === 0
            ? $this->getStartsAt()
            : min($this->registrationDeadline, $this->getStartsAt());
    }

    public function hasRegistration(): bool
    {
        return $this->registrationEnabled;
    }

    public function isRegistrationOpen(\DateTimeInterface $now): bool
    {
        return $this->registrationEnabled && !$this->isCancelled() && $this->getRegistrationClosesAt() > $now;
    }
}
