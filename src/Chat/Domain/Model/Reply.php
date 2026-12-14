<?php

declare(strict_types=1);

namespace App\Chat\Domain\Model;

final readonly class Reply
{
    /**
     * @param Source[] $sources
     */
    public function __construct(
        public ?string $content,
        public array $sources = [],
    ) {
    }
}
