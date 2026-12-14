<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Infrastructure\Searcher;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Tests\Documentation\Infrastructure\PgVectorTestCase;
use PHPUnit\Framework\Attributes\TestWith;

final class PgVectorDocumentationSearcherTest extends PgVectorTestCase
{
    private DocumentationChunk $console;

    protected function setUp(): void
    {
        parent::setUp();

        $this->console = new DocumentationChunk('8.1', 'components/console.rst', 'The Console Component', 'Installation', 'The Console component eases the creation of command-line interfaces.', 'https://symfony.com/doc/8.1/components/console.html');
        $this->indexer->index('8.1', [
            new DocumentationChunk('8.1', 'doctrine.rst', 'Databases and Doctrine', 'Mapping', 'Map an entity class to a database table with attributes.', 'https://symfony.com/doc/8.1/doctrine.html'),
            $this->console,
            new DocumentationChunk('8.1', 'forms.rst', 'Forms', 'Building Forms', 'Build a form type and render it in Twig.', 'https://symfony.com/doc/8.1/forms.html'),
        ]);
        $this->indexer->index('8.2', [
            new DocumentationChunk('8.2', 'components/console.rst', 'The Console Component', 'Installation', 'The Console component eases the creation of command-line interfaces.', 'https://symfony.com/doc/8.2/components/console.html'),
        ]);
    }

    public function testReturnsTheClosestChunksOfTheVersionFirst(): void
    {
        $chunks = $this->searcher->search('console component command-line interfaces', '8.1', limit: 5);

        $this->assertCount(3, $chunks);
        $this->assertSame($this->console->path, $chunks[0]->path);
        $this->assertSame($this->console->content, $chunks[0]->content);
        foreach ($chunks as $chunk) {
            $this->assertSame('8.1', $chunk->version);
        }
    }

    public function testGivesTheDistanceOfEachChunkInAscendingOrder(): void
    {
        $distances = array_map(static fn (DocumentationChunk $chunk): ?float => $chunk->distance, $this->searcher->search('console component command-line interfaces', '8.1', limit: 5));

        $this->assertNotContains(null, $distances);
        $sorted = $distances;
        sort($sorted);
        $this->assertSame($sorted, $distances);
    }

    public function testLeavesOutTheChunksFartherThanTheMaximumDistance(): void
    {
        $all = $this->searcher->search('console component command-line interfaces', '8.1', limit: 5);
        $this->assertNotNull($all[0]->distance);
        $this->assertNotNull($all[1]->distance);
        $this->assertLessThan($all[1]->distance, $all[0]->distance);
        $maxDistance = ($all[0]->distance + $all[1]->distance) / 2;

        $chunks = $this->searcher->search('console component command-line interfaces', '8.1', 5, $maxDistance);

        $this->assertCount(1, $chunks);
        $this->assertSame($this->console->path, $chunks[0]->path);
    }

    public function testReturnsNothingWhenEveryChunkIsTooFar(): void
    {
        $this->assertSame([], $this->searcher->search('forms', '8.1', 5, 0.0));
    }

    public function testHonoursTheLimit(): void
    {
        $this->assertCount(1, $this->searcher->search('forms', '8.1', 1));
    }

    public function testIgnoresTheChunksOfAnotherVersionCloserToTheQuestion(): void
    {
        $this->preferIndexOrderedByDistance();
        $this->indexer->index('7.4', array_map(
            static fn (int $i): DocumentationChunk => new DocumentationChunk('7.4', 'routing.rst', 'Routing', 'Creating Routes', 'Create a route'.str_repeat(' with attributes', $i), 'https://symfony.com/doc/7.4/routing.html'),
            range(1, 40),
        ));
        $alone = $this->searcher->search('How do I create a route?', '7.4', limit: 5);

        $this->indexer->index('8.0', array_map(
            static fn (int $i): DocumentationChunk => new DocumentationChunk('8.0', 'routing.rst', 'Routing', 'Creating Routes', 'How do I create a route? '.$i, 'https://symfony.com/doc/8.0/routing.html'),
            range(1, 50),
        ));

        $this->assertCount(5, $alone);
        $this->assertEquals($alone, $this->searcher->search('How do I create a route?', '7.4', limit: 5));
    }

    public function testEmbedsTheQueryAsASearchQuery(): void
    {
        $this->vectorizer->texts = [];

        $this->searcher->search('forms', '8.1', limit: 5);

        $this->assertSame(['search_query: forms'], $this->vectorizer->texts);
    }

    public function testLeavesTheWordSymfonyOutOfTheQuery(): void
    {
        $this->vectorizer->texts = [];

        $this->searcher->search('Symfony copy DTO to entity without manual mapping symfony', '8.1', limit: 5);

        $this->assertSame(['search_query: copy DTO to entity without manual mapping'], $this->vectorizer->texts);
    }

    public function testKeepsAQueryMadeOfTheWordSymfonyAlone(): void
    {
        $this->vectorizer->texts = [];

        $this->searcher->search('Symfony', '8.1', limit: 5);

        $this->assertSame(['search_query: Symfony'], $this->vectorizer->texts);
    }

    public function testOnlySearchesThePagesOfTheComponent(): void
    {
        $this->indexer->index('8.0', [
            new DocumentationChunk('8.0', 'console.rst', 'Console Commands', 'Creating a Command', 'Create a console command.', 'https://symfony.com/doc/8.0/console.html'),
            new DocumentationChunk('8.0', 'console/style.rst', 'How to Style a Console Command', 'Helper Methods', 'Style the console output.', 'https://symfony.com/doc/8.0/console/style.html'),
            new DocumentationChunk('8.0', 'components/console.rst', 'The Console Component', 'Installation', 'Install the console component.', 'https://symfony.com/doc/8.0/components/console.html'),
            new DocumentationChunk('8.0', 'components/console/helpers/table.rst', 'Table', 'Rendering a Table', 'Render a table in the console.', 'https://symfony.com/doc/8.0/components/console/helpers/table.html'),
            new DocumentationChunk('8.0', 'console_extra.rst', 'Console Extra', 'Intro', 'Not the console component.', 'https://symfony.com/doc/8.0/console_extra.html'),
            new DocumentationChunk('8.0', 'reference/console.rst', 'Console Reference', 'Options', 'Console options.', 'https://symfony.com/doc/8.0/reference/console.html'),
            new DocumentationChunk('8.0', 'forms.rst', 'Forms', 'Building Forms', 'Build a form type.', 'https://symfony.com/doc/8.0/forms.html'),
        ]);

        $paths = array_map(static fn (DocumentationChunk $chunk): string => $chunk->path, $this->searcher->search('console', '8.0', 10, component: 'console'));

        sort($paths);
        $this->assertSame(['components/console.rst', 'components/console/helpers/table.rst', 'console.rst', 'console/style.rst'], $paths);
    }

    public function testIgnoresTheChunksOfOtherPagesCloserToTheQuestion(): void
    {
        $this->preferIndexOrderedByDistance();
        $this->indexer->index('8.0', [
            ...array_map(
                static fn (int $i): DocumentationChunk => new DocumentationChunk('8.0', 'messenger.rst', 'Messenger', 'Transports', 'Send a message'.str_repeat(' through a transport', $i), 'https://symfony.com/doc/8.0/messenger.html'),
                range(1, 3),
            ),
            ...array_map(
                static fn (int $i): DocumentationChunk => new DocumentationChunk('8.0', 'mailer.rst', 'Mailer', 'Sending Emails', 'How do I send a message? '.$i, 'https://symfony.com/doc/8.0/mailer.html'),
                range(1, 50),
            ),
        ]);

        $chunks = $this->searcher->search('How do I send a message?', '8.0', limit: 5, component: 'messenger');

        $this->assertSame([
            'Send a message through a transport',
            'Send a message through a transport through a transport',
            'Send a message through a transport through a transport through a transport',
        ], array_map(static fn (DocumentationChunk $chunk): string => $chunk->content, $chunks));
    }

    #[TestWith(['form'])]
    #[TestWith(['forms'])]
    public function testMatchesTheSingularAndThePluralOfTheComponent(string $component): void
    {
        $this->indexer->index('8.0', [
            new DocumentationChunk('8.0', 'forms.rst', 'Forms', 'Building Forms', 'Build a form type.', 'https://symfony.com/doc/8.0/forms.html'),
            new DocumentationChunk('8.0', 'form/form_themes.rst', 'Form Themes', 'Intro', 'Theme a form.', 'https://symfony.com/doc/8.0/form/form_themes.html'),
            new DocumentationChunk('8.0', 'components/form.rst', 'The Form Component', 'Installation', 'Install the form component.', 'https://symfony.com/doc/8.0/components/form.html'),
            new DocumentationChunk('8.0', 'formats.rst', 'Formats', 'Intro', 'Not a form page.', 'https://symfony.com/doc/8.0/formats.html'),
        ]);

        $paths = array_map(static fn (DocumentationChunk $chunk): string => $chunk->path, $this->searcher->search('form', '8.0', 10, component: $component));

        sort($paths);
        $this->assertSame(['components/form.rst', 'form/form_themes.rst', 'forms.rst'], $paths);
    }

    public function testTakesTheUnderscoreOfAComponentLiterally(): void
    {
        $this->indexer->index('8.0', [
            new DocumentationChunk('8.0', 'service_container/tags.rst', 'Service Tags', 'Intro', 'Tag a service.', 'https://symfony.com/doc/8.0/service_container/tags.html'),
            new DocumentationChunk('8.0', 'service-container/tags.rst', 'Lookalike', 'Intro', 'Tag a service.', 'https://symfony.com/doc/8.0/service-container/tags.html'),
        ]);

        $chunks = $this->searcher->search('tags', '8.0', limit: 5, component: 'service_container');

        $this->assertCount(1, $chunks);
        $this->assertSame('service_container/tags.rst', $chunks[0]->path);
    }

    public function testListsTheIndexedVersionsHighestFirst(): void
    {
        $this->assertSame(['8.2', '8.1'], $this->searcher->versions()->all());
    }

    public function testComparesTheVersionsNumberByNumber(): void
    {
        $this->indexer->index('8.9', [new DocumentationChunk('8.9', 'routing.rst', 'Routing', 'Creating Routes', 'Define a route with an attribute.', 'https://symfony.com/doc/8.9/routing.html')]);
        $this->indexer->index('8.10', [new DocumentationChunk('8.10', 'routing.rst', 'Routing', 'Creating Routes', 'Define a route with an attribute.', 'https://symfony.com/doc/8.10/routing.html')]);

        $this->assertSame(['8.10', '8.9', '8.2', '8.1'], $this->searcher->versions()->all());
    }

    public function testIgnoresTheRowsWithoutAVersion(): void
    {
        $this->connection->executeStatement(\sprintf("INSERT INTO ai_documentation (id, metadata, embedding) VALUES ('019a0000-0000-7000-8000-0000000000ff', '{}', '[%s]')", implode(',', array_fill(0, 768, '0.1'))));

        $this->assertSame(['8.2', '8.1'], $this->searcher->versions()->all());
    }

    public function testListsNoVersionWhenNothingIsIndexed(): void
    {
        $this->connection->executeStatement('TRUNCATE ai_documentation');

        $this->assertSame([], $this->searcher->versions()->all());
    }

    public function testReturnsNothingForAnUnknownVersion(): void
    {
        $this->assertSame([], $this->searcher->search('console', '7.4', limit: 5));
    }
}
