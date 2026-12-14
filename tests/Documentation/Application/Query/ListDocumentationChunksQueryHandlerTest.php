<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Application\Query;

use App\Documentation\Application\Query\ListDocumentationChunksQuery;
use App\Documentation\Application\Query\ListDocumentationChunksQueryHandler;
use App\Documentation\Domain\Model\DocumentationChunk;
use App\Tests\Documentation\Fake\FakeDocumentationSearcher;
use PHPUnit\Framework\TestCase;

final class ListDocumentationChunksQueryHandlerTest extends TestCase
{
    public function testReturnsTheChunksFoundForTheQuestionInTheVersion(): void
    {
        $chunk = new DocumentationChunk('8.0', 'routing.rst', 'Routing', 'Creating Routes', 'Use the #[Route] attribute.', 'https://symfony.com/doc/8.0/routing.html');
        $searcher = new FakeDocumentationSearcher([$chunk]);

        $chunks = new ListDocumentationChunksQueryHandler($searcher)(new ListDocumentationChunksQuery('How to declare a route?', '8.0', limit: 5));

        $this->assertSame([$chunk], $chunks);
        $this->assertSame('How to declare a route?', $searcher->lastQuery);
        $this->assertSame('8.0', $searcher->lastVersion);
        $this->assertNull($searcher->lastMaxDistance);
        $this->assertNull($searcher->lastComponent);
    }

    public function testPassesTheRequestedLimitAndMaximumDistance(): void
    {
        $searcher = new FakeDocumentationSearcher([]);

        new ListDocumentationChunksQueryHandler($searcher)(new ListDocumentationChunksQuery('routes', '8.1', 12, 0.4));

        $this->assertSame(12, $searcher->lastLimit);
        $this->assertEqualsWithDelta(0.4, $searcher->lastMaxDistance, \PHP_FLOAT_EPSILON);
    }

    public function testPassesTheRequestedComponent(): void
    {
        $searcher = new FakeDocumentationSearcher([]);

        new ListDocumentationChunksQueryHandler($searcher)(new ListDocumentationChunksQuery('transports', '8.1', limit: 5, component: 'messenger'));

        $this->assertSame('messenger', $searcher->lastComponent);
    }

    public function testDropsTheChunksFartherThanTheMarginFromTheClosest(): void
    {
        $closest = $this->chunk('routing.rst', 0.2);
        $withinMargin = $this->chunk('controller.rst', 0.25);
        $searcher = new FakeDocumentationSearcher([$closest, $withinMargin, $this->chunk('cache.rst', 0.251), $this->chunk('mailer.rst', 0.34)]);

        $chunks = new ListDocumentationChunksQueryHandler($searcher)(new ListDocumentationChunksQuery('routes', '8.1', limit: 5, margin: 0.05));

        $this->assertSame([$closest, $withinMargin], $chunks);
    }

    public function testKeepsEveryChunkWithoutMargin(): void
    {
        $chunks = [$this->chunk('routing.rst', 0.2), $this->chunk('mailer.rst', 0.34)];

        $this->assertSame($chunks, new ListDocumentationChunksQueryHandler(new FakeDocumentationSearcher($chunks))(new ListDocumentationChunksQuery('routes', '8.1', limit: 5)));
    }

    public function testKeepsTheChunksWithoutDistance(): void
    {
        $chunks = [$this->chunk('routing.rst', null), $this->chunk('mailer.rst', null)];

        $this->assertSame($chunks, new ListDocumentationChunksQueryHandler(new FakeDocumentationSearcher($chunks))(new ListDocumentationChunksQuery('routes', '8.1', limit: 5, margin: 0.05)));
    }

    public function testListsTheChunksKeptAfterADroppedOne(): void
    {
        $chunks = [$this->chunk('routing.rst', 0.2), $this->chunk('mailer.rst', 0.34), $this->chunk('forms.rst', null)];

        $this->assertSame([$chunks[0], $chunks[2]], new ListDocumentationChunksQueryHandler(new FakeDocumentationSearcher($chunks))(new ListDocumentationChunksQuery('routes', '8.1', limit: 5, margin: 0.05)));
    }

    private function chunk(string $path, ?float $distance): DocumentationChunk
    {
        return new DocumentationChunk('8.1', $path, 'Title', 'Section', 'Content.', 'https://symfony.com/doc/8.1/'.$path, $distance);
    }
}
