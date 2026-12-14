<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Port;

use App\Documentation\Domain\Model\DocumentationChunk;

interface DocumentationIndexerInterface
{
    /**
     * @param iterable<DocumentationChunk> $chunks
     */
    public function index(string $version, iterable $chunks): int;
}
