<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\Tool;

use App\Chat\Infrastructure\Tool\DocumentationSearchTool;
use App\Documentation\Domain\Model\DocumentationChunk;
use App\Tests\Documentation\Fake\FakeDocumentationSearcher;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\Toolbox\Source\Source;

final class DocumentationSearchToolTest extends TestCase
{
    public function testSearchesTheLatestVersionAndReturnsTheChunks(): void
    {
        $searcher = new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'routing.rst', 'Routing', 'Creating Routes', 'Use the #[Route] attribute.', 'https://symfony.com/doc/8.1/routing.html#creating-routes'),
            new DocumentationChunk('8.1', 'controller.rst', 'Controller', 'Redirecting', 'Call redirectToRoute().', 'https://symfony.com/doc/8.1/controller.html#redirecting'),
        ]);
        $tool = new DocumentationSearchTool($searcher);

        $this->assertSame(<<<'TEXT'
            ## Routing > Creating Routes
            URL: https://symfony.com/doc/8.1/routing.html#creating-routes

            Use the #[Route] attribute.

            ---

            ## Controller > Redirecting
            URL: https://symfony.com/doc/8.1/controller.html#redirecting

            Call redirectToRoute().
            TEXT, $tool('How to declare a route?'));
        $this->assertSame('How to declare a route?', $searcher->lastQuery);
        $this->assertSame('8.2', $searcher->lastVersion);
        $this->assertSame(5, $searcher->lastLimit);
        $this->assertNull($searcher->lastComponent);
    }

    public function testSearchesTheVersionNamed(): void
    {
        $searcher = new FakeDocumentationSearcher([], ['8.2', '8.1']);

        new DocumentationSearchTool($searcher)('How to declare a route?', version: '8.1');

        $this->assertSame('8.1', $searcher->lastVersion);
    }

    public function testSaysSoWithoutSearchingWhenTheVersionNamedIsNotIndexed(): void
    {
        $searcher = new FakeDocumentationSearcher([
            new DocumentationChunk('8.2', 'routing.rst', 'Routing', 'Creating Routes', 'Use the #[Route] attribute.', 'https://symfony.com/doc/8.2/routing.html#creating-routes'),
        ], ['8.2', '8.1']);
        $tool = new DocumentationSearchTool($searcher);

        $this->assertSame('Symfony 7.4 is not indexed. Indexed versions: 8.2, 8.1. Do not search it again: find the answer about Symfony 7.4 by your own means, and say that it does not come from the indexed documentation.', $tool('How to declare a route?', version: '7.4'));
        $this->assertNull($searcher->lastQuery);
        $this->assertSame([], $tool->getSourceCollection()->all());
    }

    public function testTakesAVersionNotWrittenMajorMinorAsNotIndexed(): void
    {
        $searcher = new FakeDocumentationSearcher([], ['8.2', '8.1']);

        $this->assertSame('Symfony 8 is not indexed. Indexed versions: 8.2, 8.1. Do not search it again: find the answer about Symfony 8 by your own means, and say that it does not come from the indexed documentation.', new DocumentationSearchTool($searcher)('How to declare a route?', version: '8'));
        $this->assertNull($searcher->lastQuery);
    }

    public function testSaysSoWithoutSearchingWhenTheIndexIsEmptyAndAVersionIsNamed(): void
    {
        $searcher = new FakeDocumentationSearcher([], []);

        $this->assertSame('The documentation index is empty.', new DocumentationSearchTool($searcher)('How to declare a route?', version: '8.1'));
        $this->assertNull($searcher->lastQuery);
    }

    public function testSearchesTheRequestedComponent(): void
    {
        $searcher = new FakeDocumentationSearcher([]);

        new DocumentationSearchTool($searcher)('transports', 'messenger');

        $this->assertSame('messenger', $searcher->lastComponent);
    }

    public function testSuggestsSearchingWithoutTheComponentWhenNothingMatches(): void
    {
        $tool = new DocumentationSearchTool(new FakeDocumentationSearcher([], versions: ['8.2']));

        $this->assertSame('No chunk of the "messenger" pages of the Symfony 8.2 documentation matches this query. Search again without the component, which may be named differently in the documentation.', $tool('transports', 'messenger'));
    }

    public function testAddsOneSourcePerChunkTitledWithItsPageAndSection(): void
    {
        $tool = new DocumentationSearchTool(new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'routing.rst', 'Routing', 'Creating Routes', 'Use the #[Route] attribute.', 'https://symfony.com/doc/8.1/routing.html#creating-routes'),
            new DocumentationChunk('8.1', 'routing.rst', 'Routing', 'Generating URLs in Services', 'Inject the router.', 'https://symfony.com/doc/8.1/routing.html#generating-urls-in-services'),
        ]));

        $tool('How to declare a route?');

        $this->assertEquals([
            new Source('Routing > Creating Routes', 'https://symfony.com/doc/8.1/routing.html#creating-routes', 'Use the #[Route] attribute.'),
            new Source('Routing > Generating URLs in Services', 'https://symfony.com/doc/8.1/routing.html#generating-urls-in-services', 'Inject the router.'),
        ], $tool->getSourceCollection()->all());
    }

    public function testTitlesTheSourceOfAPageFirstSectionWithThePageAlone(): void
    {
        $tool = new DocumentationSearchTool(new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'routing.rst', 'Routing', 'Routing', 'Routes map URLs to controllers.', 'https://symfony.com/doc/8.1/routing.html'),
        ]));

        $tool('What is routing?');

        $this->assertEquals([new Source('Routing', 'https://symfony.com/doc/8.1/routing.html', 'Routes map URLs to controllers.')], $tool->getSourceCollection()->all());
    }

    public function testSaysSoWhenNothingMatches(): void
    {
        $tool = new DocumentationSearchTool(new FakeDocumentationSearcher([], versions: ['8.2']));

        $this->assertSame('No chunk of the Symfony 8.2 documentation matches this query.', $tool('How to bake a cake?'));
        $this->assertSame([], $tool->getSourceCollection()->all());
    }

    public function testSaysSoWithoutSearchingWhenTheIndexIsEmpty(): void
    {
        $searcher = new FakeDocumentationSearcher([], []);
        $tool = new DocumentationSearchTool($searcher);

        $this->assertSame('The documentation index is empty.', $tool('How to declare a route?'));
        $this->assertNull($searcher->lastQuery);
    }
}
