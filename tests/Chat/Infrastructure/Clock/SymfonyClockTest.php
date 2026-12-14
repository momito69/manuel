<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\Clock;

use App\Chat\Infrastructure\Clock\SymfonyClock;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

final class SymfonyClockTest extends TestCase
{
    public function testTellsTheTimeOfTheSymfonyClock(): void
    {
        $now = new \DateTimeImmutable('2026-11-25 10:00:00+00:00');

        $this->assertEquals($now, new SymfonyClock(new MockClock($now))->now());
    }
}
