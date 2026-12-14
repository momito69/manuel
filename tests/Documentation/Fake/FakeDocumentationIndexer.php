<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Fake;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Port\DocumentationIndexerInterface;

final class FakeDocumentationIndexer implements DocumentationIndexerInterface
{
    /** @var array<string, DocumentationChunk[]> */
    public array $indexed = [];

    public function index(string $version, iterable $chunks): int
    {
        $this->indexed[$version] = iterator_to_array($chunks, false);

        return \count($this->indexed[$version]);
    }
}
