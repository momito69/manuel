<?php

declare(strict_types=1);

namespace App\Documentation\Application\Query;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Shared\Application\Query\QueryInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements QueryInterface<DocumentationChunk[]>
 */
final readonly class ListDocumentationChunksQuery implements QueryInterface
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 1000)]
        public string $question,
        #[Assert\Regex('/^\d+\.\d+$/D')]
        public string $version,
        #[Assert\Range(min: 1, max: 20)]
        public int $limit,
        #[Assert\Range(min: 0, max: 2)]
        public ?float $maxDistance = null,
        #[Assert\Range(min: 0, max: 2)]
        public ?float $margin = null,
        #[Assert\Regex('/^[a-z][a-z0-9_]*$/D')]
        public ?string $component = null,
    ) {
    }
}
