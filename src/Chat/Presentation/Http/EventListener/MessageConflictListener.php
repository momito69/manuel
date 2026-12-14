<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\EventListener;

use App\Chat\Domain\Exception\MessageConflictException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

#[AsEventListener]
final class MessageConflictListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof MessageConflictException) {
            return;
        }

        $event->setThrowable(new ConflictHttpException($exception->getMessage(), $exception));
    }
}
