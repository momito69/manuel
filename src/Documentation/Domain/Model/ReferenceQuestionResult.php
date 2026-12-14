<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Model;

final readonly class ReferenceQuestionResult
{
    public function __construct(
        public ReferenceQuestion $question,
        public ?int $rank,
        public ?float $distance,
        public ?float $closest,
    ) {
    }
}
