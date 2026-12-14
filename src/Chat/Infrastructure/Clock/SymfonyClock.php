<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Clock;

use App\Chat\Domain\Port\ClockInterface;
use Symfony\Component\Clock\ClockInterface as SymfonyClockInterface;

final readonly class SymfonyClock implements ClockInterface
{
    public function __construct(
        private SymfonyClockInterface $clock,
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->clock->now();
    }
}
