<?php

declare(strict_types=1);

namespace App\Documentation\Application\Query;

use App\Documentation\Domain\Model\DocumentationSearchEvaluation;
use App\Documentation\Domain\Model\ReferenceQuestionResult;
use App\Documentation\Domain\Port\DocumentationSearcherInterface;
use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class EvaluateDocumentationSearchQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private DocumentationSearcherInterface $searcher,
    ) {
    }

    public function __invoke(EvaluateDocumentationSearchQuery $query): DocumentationSearchEvaluation
    {
        $results = [];
        foreach ($query->questions as $question) {
            $chunks = $this->searcher->search($question->question, $query->version, $query->limit);

            $rank = $distance = null;
            foreach ($chunks as $index => $chunk) {
                if (\in_array($chunk->path, $question->pages, true)) {
                    $rank = $index + 1;
                    $distance = $chunk->distance;

                    break;
                }
            }

            $results[] = new ReferenceQuestionResult($question, $rank, $distance, $chunks[0]->distance ?? null);
        }

        return new DocumentationSearchEvaluation($results, $query->limit, $query->maxDistance);
    }
}
