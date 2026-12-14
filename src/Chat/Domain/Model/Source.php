<?php

declare(strict_types=1);

namespace App\Chat\Domain\Model;

final readonly class Source
{
    public function __construct(
        public string $title,
        public string $url,
    ) {
    }
}
