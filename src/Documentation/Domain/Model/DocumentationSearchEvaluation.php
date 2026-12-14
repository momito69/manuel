<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Model;

final readonly class DocumentationSearchEvaluation
{
    public const int TOP = 5;

    /**
     * @param ReferenceQuestionResult[] $results
     */
    public function __construct(
        public array $results,
        public int $limit,
        public ?float $maxDistance,
    ) {
    }

    public function covered(): int
    {
        return \count($this->coveredResults());
    }

    public function uncovered(): int
    {
        return \count($this->uncoveredResults());
    }

    public function foundInTop(): int
    {
        return \count($this->foundInTopResults());
    }

    public function foundInLimit(): int
    {
        return \count(array_filter($this->coveredResults(), static fn (ReferenceQuestionResult $result): bool => null !== $result->rank));
    }

    public function farthestFound(): ?float
    {
        $distances = array_filter(array_map(static fn (ReferenceQuestionResult $result): ?float => $result->distance, $this->foundInTopResults()), static fn (?float $distance): bool => null !== $distance);

        return [] === $distances ? null : max($distances);
    }

    public function closestUncovered(): ?float
    {
        $distances = array_filter(array_map(static fn (ReferenceQuestionResult $result): ?float => $result->closest, $this->uncoveredResults()), static fn (?float $distance): bool => null !== $distance);

        return [] === $distances ? null : min($distances);
    }

    public function kept(): ?int
    {
        $maxDistance = $this->maxDistance;
        if (null === $maxDistance) {
            return null;
        }

        return \count(array_filter($this->foundInTopResults(), static fn (ReferenceQuestionResult $result): bool => null !== $result->distance && $result->distance <= $maxDistance));
    }

    public function silent(): ?int
    {
        $maxDistance = $this->maxDistance;
        if (null === $maxDistance) {
            return null;
        }

        return \count(array_filter($this->uncoveredResults(), static fn (ReferenceQuestionResult $result): bool => null === $result->closest || $result->closest > $maxDistance));
    }

    /**
     * @return ReferenceQuestionResult[]
     */
    private function coveredResults(): array
    {
        return array_filter($this->results, static fn (ReferenceQuestionResult $result): bool => $result->question->isCovered());
    }

    /**
     * @return ReferenceQuestionResult[]
     */
    private function uncoveredResults(): array
    {
        return array_filter($this->results, static fn (ReferenceQuestionResult $result): bool => !$result->question->isCovered());
    }

    /**
     * @return ReferenceQuestionResult[]
     */
    private function foundInTopResults(): array
    {
        return array_filter($this->coveredResults(), static fn (ReferenceQuestionResult $result): bool => null !== $result->rank && $result->rank <= self::TOP);
    }
}
