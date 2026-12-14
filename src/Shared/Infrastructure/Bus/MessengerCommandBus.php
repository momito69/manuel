<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use App\Shared\Application\Command\CommandInterface;
use App\Shared\Application\Port\CommandBusInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;

final class MessengerCommandBus implements CommandBusInterface
{
    use HandleTrait;

    public function __construct(
        #[Autowire(service: 'command.bus')]
        private MessageBusInterface $messageBus,
    ) {
    }

    public function command(CommandInterface $command): mixed
    {
        try {
            return $this->handle($command);
        } catch (HandlerFailedException $exception) {
            $wrapped = $exception->getWrappedExceptions();

            throw 1 === \count($wrapped) ? current($wrapped) : $exception;
        }
    }
}
