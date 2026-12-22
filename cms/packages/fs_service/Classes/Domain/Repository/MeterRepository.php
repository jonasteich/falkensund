<?php

declare(strict_types=1);

namespace Falkensund\FsService\Domain\Repository;

use Falkensund\FsService\Domain\Model\Meter;
use TYPO3\CMS\Extbase\Persistence\QueryInterface;
use TYPO3\CMS\Extbase\Persistence\QueryResultInterface;
use TYPO3\CMS\Extbase\Persistence\Repository;

/**
 * @extends Repository<Meter>
 */
class MeterRepository extends Repository
{
    /** @var array<non-empty-string, QueryInterface::ORDER_*> */
    protected $defaultOrderings = ['commodity' => QueryInterface::ORDER_ASCENDING, 'number' => QueryInterface::ORDER_ASCENDING];

    /**
     * @return QueryResultInterface<int, Meter>
     */
    public function findByOwner(int $frontendUser): QueryResultInterface
    {
        return $this->findBy(['owner' => $frontendUser]);
    }
}
