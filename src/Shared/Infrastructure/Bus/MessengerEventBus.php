<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use App\Shared\Application\Event\EventInterface;
use App\Shared\Application\Port\EventBusInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\DispatchAfterCurrentBusStamp;

final readonly class MessengerEventBus implements EventBusInterface
{
    public function __construct(
        #[Target('event.bus')]
        private MessageBusInterface $messageBus,
    ) {
    }

    public function publish(EventInterface $event): void
    {
        $this->messageBus->dispatch(
            new Envelope($event)->with(new DispatchAfterCurrentBusStamp()),
        );
    }
}
