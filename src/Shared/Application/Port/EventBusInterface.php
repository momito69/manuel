<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

use App\Shared\Application\Event\EventInterface;

interface EventBusInterface
{
    public function publish(EventInterface $event): void;
}
