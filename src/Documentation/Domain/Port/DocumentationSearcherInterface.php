<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Port;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Model\IndexedVersions;

interface DocumentationSearcherInterface
{
    /**
     * @return DocumentationChunk[]
     */
    public function search(string $query, string $version, int $limit, ?float $maxDistance = null, ?string $component = null): array;

    public function versions(): IndexedVersions;
}
