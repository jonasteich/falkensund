<?php

declare(strict_types=1);

namespace Falkensund\FsEvents\Domain\Repository;

use Falkensund\FsEvents\Domain\EventDemand;
use Falkensund\FsEvents\Domain\Model\Event;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Event>
 */
class EventRepository extends Repository
{
    /** @var array<non-empty-string, QueryInterface::ORDER_*> */
    protected $defaultOrderings = ['startsAt' => QueryInterface::ORDER_ASCENDING, 'uid' => QueryInterface::ORDER_ASCENDING];

    public function __construct(private readonly Context $context)
    {
        parent::__construct();
    }

    /**
     * Running events stay in the list until they are over.
     *
     * @return QueryResultInterface<int, Event>
     */
    public function findUpcoming(EventDemand $demand = new EventDemand(), int $limit = 0): QueryResultInterface
    {
        $query = $this->createQuery();
        $constraints = [$query->greaterThan('endsAt', $this->context->getPropertyFromAspect('date', 'timestamp'))];
        if ($demand->category > 0) {
            $constraints[] = $query->contains('categories', $demand->category);
        }
        if ($demand->month !== null) {
            $constraints[] = $query->lessThan('startsAt', $demand->month->modify('+1 month')->getTimestamp());
            $constraints[] = $query->greaterThanOrEqual('endsAt', $demand->month->getTimestamp());
        }
        $query->matching($query->logicalAnd(...$constraints));
        if ($limit > 0) {
            $query->setLimit($limit);
        }
        return $query->execute();
    }

    /**
     * findByUid() ignores the storage page. An event of another website must not be reachable here.
     *
     * $uid is the one of the default language. A language-aware query compares it with the uid of the translation
     * and finds nothing, so the language is left to the overlay (strict: no translation, no event).
     */
    public function findOneOnThisSite(int $uid): ?Event
    {
        $query = $this->createQuery();
        $query->getQuerySettings()->setRespectSysLanguage(false);
        $query->matching($query->equals('uid', $uid));
        return $query->execute()->getFirst();
    }
}
