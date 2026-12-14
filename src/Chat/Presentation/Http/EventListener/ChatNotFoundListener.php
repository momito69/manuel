<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\EventListener;

use App\Chat\Domain\Exception\ChatNotFoundException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[AsEventListener]
final class ChatNotFoundListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof ChatNotFoundException) {
            return;
        }

        $event->setThrowable(new NotFoundHttpException($exception->getMessage(), $exception));
    }
}
