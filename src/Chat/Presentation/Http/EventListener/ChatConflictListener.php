<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\EventListener;

use App\Chat\Domain\Exception\ChatConflictException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

#[AsEventListener]
final class ChatConflictListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof ChatConflictException) {
            return;
        }

        $event->setThrowable(new ConflictHttpException($exception->getMessage(), $exception));
    }
}
