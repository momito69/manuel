<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Bus;

use App\Shared\Application\Port\QueryBusInterface;
use App\Shared\Application\Query\QueryInterface;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\HandleTrait;
use Symfony\Component\Messenger\MessageBusInterface;

final class MessengerQueryBus implements QueryBusInterface
{
    use HandleTrait;

    public function __construct(
        #[Target('query.bus')]
        private MessageBusInterface $messageBus,
    ) {
    }

    public function query(QueryInterface $query): mixed
    {
        try {
            return $this->handle($query);
        } catch (HandlerFailedException $exception) {
            $wrapped = $exception->getWrappedExceptions();

            throw 1 === \count($wrapped) ? current($wrapped) : $exception;
        }
    }
}
