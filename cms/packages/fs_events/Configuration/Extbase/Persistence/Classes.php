<?php

declare(strict_types=1);

use Falkensund\FsEvents\Domain\Model\Event;
use Falkensund\FsEvents\Domain\Model\Location;

return [
    Event::class => ['tableName' => 'tx_fsevents_event'],
    Location::class => ['tableName' => 'tx_fssitepackage_location'],
];
