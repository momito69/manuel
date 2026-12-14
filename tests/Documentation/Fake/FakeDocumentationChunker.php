<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Fake;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Port\DocumentationChunkerInterface;

final class FakeDocumentationChunker implements DocumentationChunkerInterface
{
    public ?string $lastPath = null;
    public ?string $lastVersion = null;

    /**
     * @param iterable<DocumentationChunk> $chunks
     */
    public function __construct(
        private readonly iterable $chunks,
    ) {
    }

    public function chunk(string $path, string $version): iterable
    {
        $this->lastPath = $path;
        $this->lastVersion = $version;

        return $this->chunks;
    }
}
