<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Bus;

use App\Shared\Application\Event\EventInterface;
use App\Shared\Infrastructure\Bus\MessengerEventBus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

final class MessengerEventBusTest extends TestCase
{
    public function testPublishesTheEventDeferredAfterCurrentBus(): void
    {
        $spy = new SpyMessageBus();
        $event = new class implements EventInterface {};

        new MessengerEventBus($spy)->publish($event);

        $this->assertCount(1, $spy->dispatched);
        $this->assertSame($event, $spy->dispatched[0]->getMessage());
        $this->assertInstanceOf(DispatchAfterCurrentBusStamp::class, $spy->dispatched[0]->last(DispatchAfterCurrentBusStamp::class));
    }
}
