<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Fake;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Model\IndexedVersions;
use App\Documentation\Domain\Port\DocumentationSearcherInterface;

final class FakeDocumentationSearcher implements DocumentationSearcherInterface
{
    public ?string $lastQuery = null;
    public ?string $lastVersion = null;
    public ?int $lastLimit = null;
    public ?float $lastMaxDistance = null;
    public ?string $lastComponent = null;

    /**
     * @param DocumentationChunk[] $results
     * @param string[]             $versions
     */
    public function __construct(
        private readonly array $results,
        public array $versions = ['8.2'],
    ) {
    }

    public function versions(): IndexedVersions
    {
        return new IndexedVersions($this->versions);
    }

    public function search(string $query, string $version, int $limit, ?float $maxDistance = null, ?string $component = null): array
    {
        $this->lastQuery = $query;
        $this->lastVersion = $version;
        $this->lastLimit = $limit;
        $this->lastMaxDistance = $maxDistance;
        $this->lastComponent = $component;

        return $this->results;
    }
}
