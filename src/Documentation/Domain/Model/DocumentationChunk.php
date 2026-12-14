<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Model;

final readonly class DocumentationChunk
{
    public function __construct(
        public string $version,
        public string $path,
        public string $pageTitle,
        public string $sectionTitle,
        public string $content,
        public string $url,
        public ?float $distance = null,
    ) {
    }

    public function hasAnchor(): bool
    {
        return str_contains($this->url, '#');
    }
}
