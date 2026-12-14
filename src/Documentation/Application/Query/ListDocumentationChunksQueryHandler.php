<?php

declare(strict_types=1);

namespace App\Documentation\Application\Query;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Port\DocumentationSearcherInterface;
use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class ListDocumentationChunksQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private DocumentationSearcherInterface $searcher,
    ) {
    }

    /**
     * @return DocumentationChunk[]
     */
    public function __invoke(ListDocumentationChunksQuery $query): array
    {
        $chunks = $this->searcher->search($query->question, $query->version, $query->limit, $query->maxDistance, $query->component);
        $closest = $chunks[0]->distance ?? null;
        if (null === $query->margin || null === $closest) {
            return $chunks;
        }

        return array_values(array_filter($chunks, static fn (DocumentationChunk $chunk): bool => null === $chunk->distance || $chunk->distance <= $closest + $query->margin));
    }
}
