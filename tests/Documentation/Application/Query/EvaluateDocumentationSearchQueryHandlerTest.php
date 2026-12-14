<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Application\Query;

use App\Documentation\Application\Query\EvaluateDocumentationSearchQuery;
use App\Documentation\Application\Query\EvaluateDocumentationSearchQueryHandler;
use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Model\ReferenceQuestion;
use App\Documentation\Domain\Model\ReferenceQuestionResult;
use App\Tests\Documentation\Fake\FakeDocumentationSearcher;
use PHPUnit\Framework\TestCase;

final class EvaluateDocumentationSearchQueryHandlerTest extends TestCase
{
    private FakeDocumentationSearcher $searcher;

    protected function setUp(): void
    {
        $chunks = [];
        foreach (['index', 'setup', 'routing', 'forms', 'mailer', 'cache', 'testing'] as $index => $page) {
            $chunks[] = new DocumentationChunk('8.1', $page.'.rst', ucfirst($page), 'Intro', 'Text', 'https://symfony.com/doc/8.1/'.$page.'.html', 0.1 + $index / 10);
        }
        $this->searcher = new FakeDocumentationSearcher($chunks);
    }

    public function testGivesTheRankAndDistanceOfTheFirstExpectedPageReturned(): void
    {
        $evaluation = ($this->handler())(new EvaluateDocumentationSearchQuery([
            new ReferenceQuestion('Routes?', ['forms.rst', 'routing.rst']),
            new ReferenceQuestion('Caching?', ['cache.rst']),
            new ReferenceQuestion('Process?', ['components/process.rst']),
            new ReferenceQuestion('Cakes?'),
        ], '7.4', 12, 0.35));

        $this->assertSame([3, 6, null, null], array_map(static fn (ReferenceQuestionResult $result): ?int => $result->rank, $evaluation->results));
        $this->assertEqualsWithDelta([0.3, 0.6], array_map(static fn (ReferenceQuestionResult $result): ?float => $result->distance, \array_slice($evaluation->results, 0, 2)), 1e-9);
        $this->assertNull($evaluation->results[2]->distance);
        $this->assertSame([0.1, 0.1, 0.1, 0.1], array_map(static fn (ReferenceQuestionResult $result): ?float => $result->closest, $evaluation->results));
        $this->assertSame(12, $evaluation->limit);
        $this->assertEqualsWithDelta(0.35, $evaluation->maxDistance, \PHP_FLOAT_EPSILON);
    }

    public function testSearchesEachQuestionInTheVersionWithoutThreshold(): void
    {
        ($this->handler())(new EvaluateDocumentationSearchQuery([new ReferenceQuestion('Cakes?')], '7.4', 8, 0.2));

        $this->assertSame('Cakes?', $this->searcher->lastQuery);
        $this->assertSame('7.4', $this->searcher->lastVersion);
        $this->assertSame(8, $this->searcher->lastLimit);
        $this->assertNull($this->searcher->lastMaxDistance);
    }

    public function testGivesNoClosestDistanceWhenNothingIsReturned(): void
    {
        $evaluation = new EvaluateDocumentationSearchQueryHandler(new FakeDocumentationSearcher([]))(new EvaluateDocumentationSearchQuery([new ReferenceQuestion('Cakes?')], '8.1', 10));

        $this->assertNull($evaluation->results[0]->closest);
    }

    private function handler(): EvaluateDocumentationSearchQueryHandler
    {
        return new EvaluateDocumentationSearchQueryHandler($this->searcher);
    }
}
