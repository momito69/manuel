<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

use App\Shared\Application\Command\CommandInterface;

interface CommandBusInterface
{
    /**
     * @template TResult
     *
     * @param CommandInterface<TResult> $command
     *
     * @return TResult
     */
    public function command(CommandInterface $command): mixed;
}
