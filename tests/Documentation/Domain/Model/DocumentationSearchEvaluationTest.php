<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Domain\Model;

use App\Documentation\Domain\Model\DocumentationSearchEvaluation;
use App\Documentation\Domain\Model\ReferenceQuestion;
use App\Documentation\Domain\Model\ReferenceQuestionResult;
use PHPUnit\Framework\TestCase;

final class DocumentationSearchEvaluationTest extends TestCase
{
    public function testCountsTheExpectedPagesFoundInTheTopAndInTheLimit(): void
    {
        $evaluation = $this->evaluation(null);

        $this->assertSame(4, $evaluation->covered());
        $this->assertSame(2, $evaluation->foundInTop());
        $this->assertSame(3, $evaluation->foundInLimit());
        $this->assertSame(2, $evaluation->uncovered());
    }

    public function testGivesTheFarthestExpectedPageOfTheTopAndTheClosestChunkToAnUncoveredQuestion(): void
    {
        $evaluation = $this->evaluation(null);

        $this->assertEqualsWithDelta(0.3, $evaluation->farthestFound(), \PHP_FLOAT_EPSILON);
        $this->assertEqualsWithDelta(0.24, $evaluation->closestUncovered(), \PHP_FLOAT_EPSILON);
    }

    public function testCountsNothingKeptWithoutAMaximumDistance(): void
    {
        $evaluation = $this->evaluation(null);

        $this->assertNull($evaluation->kept());
        $this->assertNull($evaluation->silent());
    }

    public function testCountsWhatAMaximumDistanceKeepsAndLeavesSilent(): void
    {
        $evaluation = $this->evaluation(0.25);

        $this->assertSame(1, $evaluation->kept());
        $this->assertSame(1, $evaluation->silent());
    }

    public function testKeepsAPageExactlyAtTheMaximumDistance(): void
    {
        $evaluation = $this->evaluation(0.3);

        $this->assertSame(2, $evaluation->kept());
        $this->assertSame(1, $evaluation->silent());
    }

    public function testDoesNotCountAsSilentAnUncoveredQuestionExactlyAtTheMaximumDistance(): void
    {
        $this->assertSame(0, $this->evaluation(0.32)->silent());
    }

    public function testGivesTheClosestChunkAmongTheUncoveredQuestionsThatGotOne(): void
    {
        $evaluation = new DocumentationSearchEvaluation([
            new ReferenceQuestionResult(new ReferenceQuestion('Cakes?'), null, null, null),
            new ReferenceQuestionResult(new ReferenceQuestion('France?'), null, null, 0.24),
        ], 10, null);

        $this->assertEqualsWithDelta(0.24, $evaluation->closestUncovered(), \PHP_FLOAT_EPSILON);
    }

    public function testGivesNoDistanceWhenNothingWasFound(): void
    {
        $evaluation = new DocumentationSearchEvaluation([
            new ReferenceQuestionResult(new ReferenceQuestion('Routes?', ['routing.rst']), null, null, null),
            new ReferenceQuestionResult(new ReferenceQuestion('Cakes?'), null, null, null),
        ], 10, 0.35);

        $this->assertNull($evaluation->farthestFound());
        $this->assertNull($evaluation->closestUncovered());
        $this->assertSame(0, $evaluation->kept());
        $this->assertSame(1, $evaluation->silent());
    }

    private function evaluation(?float $maxDistance): DocumentationSearchEvaluation
    {
        return new DocumentationSearchEvaluation([
            new ReferenceQuestionResult(new ReferenceQuestion('Routes?', ['routing.rst']), 1, 0.2, 0.2),
            new ReferenceQuestionResult(new ReferenceQuestion('Forms?', ['forms.rst']), 5, 0.3, 0.1),
            new ReferenceQuestionResult(new ReferenceQuestion('Mailer?', ['mailer.rst']), 6, 0.4, 0.15),
            new ReferenceQuestionResult(new ReferenceQuestion('Process?', ['components/process.rst']), null, null, 0.2),
            new ReferenceQuestionResult(new ReferenceQuestion('Cakes?'), null, null, 0.32),
            new ReferenceQuestionResult(new ReferenceQuestion('France?'), null, null, 0.24),
        ], 10, $maxDistance);
    }
}
