<?php

declare(strict_types=1);

namespace App\Documentation\Application\Query;

use App\Documentation\Domain\Model\DocumentationSearchEvaluation;
use App\Documentation\Domain\Model\ReferenceQuestion;
use App\Shared\Application\Query\QueryInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements QueryInterface<DocumentationSearchEvaluation>
 */
final readonly class EvaluateDocumentationSearchQuery implements QueryInterface
{
    /**
     * @param ReferenceQuestion[] $questions
     */
    public function __construct(
        #[Assert\Count(min: 1)]
        public array $questions,
        #[Assert\Regex('/^\d+\.\d+$/D')]
        public string $version,
        #[Assert\Range(min: DocumentationSearchEvaluation::TOP, max: 20)]
        public int $limit,
        #[Assert\Range(min: 0, max: 2)]
        public ?float $maxDistance = null,
    ) {
    }
}
