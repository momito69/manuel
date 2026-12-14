<?php

declare(strict_types=1);

namespace App\Tests\Chat\Fake;

use App\Chat\Domain\Port\ClockInterface;

final class FakeClock implements ClockInterface
{
    public function __construct(
        public \DateTimeImmutable $now,
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->now;
    }
}
