<?php

declare(strict_types=1);

namespace App\Shared\Application\Event;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('messenger.message_handler', ['bus' => 'event.bus'])]
interface EventHandlerInterface
{
}
