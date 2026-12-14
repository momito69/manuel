<?php

declare(strict_types=1);

namespace App\Shared\Application\Port;

use App\Shared\Application\Query\QueryInterface;

interface QueryBusInterface
{
    /**
     * @template TResult
     *
     * @param QueryInterface<TResult> $query
     *
     * @return TResult
     */
    public function query(QueryInterface $query): mixed;
}
