<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Model;

final readonly class ReferenceQuestion
{
    /**
     * @param string[] $pages
     */
    public function __construct(
        public string $question,
        public array $pages = [],
    ) {
    }

    public function isCovered(): bool
    {
        return [] !== $this->pages;
    }
}
