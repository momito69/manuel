<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Bus;

use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Messenger\Stamp\HandledStamp;

final class SpyMessageBus implements MessageBusInterface
{
    /** @var Envelope[] */
    public array $dispatched = [];

    public function __construct(
        public mixed $result = null,
        public bool $handled = true,
        /** @var \Throwable[] */
        public array $failures = [],
    ) {
    }

    public function dispatch(object $message, array $stamps = []): Envelope
    {
        $envelope = Envelope::wrap($message, $stamps);
        $this->dispatched[] = $envelope;
        if ([] !== $this->failures) {
            throw new HandlerFailedException($envelope, $this->failures);
        }

        return $this->handled
            ? $envelope->with(new HandledStamp($this->result, 'spy'))
            : $envelope;
    }
}
