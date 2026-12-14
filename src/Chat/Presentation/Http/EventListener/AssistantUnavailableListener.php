<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\EventListener;

use App\Chat\Domain\Exception\AssistantUnavailableException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

#[AsEventListener]
final class AssistantUnavailableListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        if (!$exception instanceof AssistantUnavailableException) {
            return;
        }

        $event->setThrowable(new TooManyRequestsHttpException(null, $exception->getMessage(), $exception));
    }
}
