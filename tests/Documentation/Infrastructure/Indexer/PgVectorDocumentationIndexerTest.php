<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Infrastructure\Indexer;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Tests\Documentation\Infrastructure\PgVectorTestCase;

final class PgVectorDocumentationIndexerTest extends PgVectorTestCase
{
    public function testIndexesEveryChunkOfTheVersion(): void
    {
        $count = $this->indexer->index('8.1', [
            $this->chunk('8.1', 'index.rst', 'Symfony Documentation'),
            $this->chunk('8.1', 'index.rst', 'Getting Started'),
            $this->chunk('8.1', 'setup.rst', 'Installing Symfony'),
        ]);

        $this->assertSame(3, $count);
        $this->assertSame(3, $this->rows('8.1'));
    }

    public function testReplacingAVersionLeavesNoDuplicateAndKeepsTheOthers(): void
    {
        $this->indexer->index('8.1', [
            $this->chunk('8.1', 'index.rst', 'Old intro'),
            $this->chunk('8.1', 'index.rst', 'Old getting started'),
            $this->chunk('8.1', 'setup.rst', 'Old installing'),
        ]);
        $this->indexer->index('8.2', [$this->chunk('8.2', 'index.rst', 'Intro 8.2')]);

        $count = $this->indexer->index('8.1', [
            $this->chunk('8.1', 'index.rst', 'New intro'),
            $this->chunk('8.1', 'index.rst', 'Getting Started'),
        ]);

        $this->assertSame(2, $count);
        $this->assertSame(2, $this->rows('8.1'));
        $this->assertSame(1, $this->rows('8.2'));
    }

    public function testSkipsTheChunksWithoutContent(): void
    {
        $count = $this->indexer->index('8.1', [
            $this->chunk('8.1', 'index.rst', 'Symfony Documentation'),
            new DocumentationChunk('8.1', 'index.rst', 'Page index.rst', 'Heading only', " \n\t", 'https://symfony.com/doc/8.1/index.html'),
            $this->chunk('8.1', 'setup.rst', 'Installing Symfony'),
        ]);

        $this->assertSame(2, $count);
        $this->assertSame(2, $this->rows('8.1'));
    }

    public function testStoresTheChunkAsMetadata(): void
    {
        $this->indexer->index('8.1', [$this->chunk('8.1', 'components/console.rst', 'Installation')]);

        $metadata = $this->connection->fetchOne('SELECT metadata FROM ai_documentation');
        $this->assertIsString($metadata);
        $this->assertEquals([
            'version' => '8.1',
            'path' => 'components/console.rst',
            'page_title' => 'Page components/console.rst',
            'section_title' => 'Installation',
            'url' => 'https://symfony.com/doc/8.1/components/console.html',
            '_text' => 'Installation: body of components/console.rst',
        ], json_decode($metadata, true));
    }

    public function testEmbedsTheChunkAsASearchDocumentWithItsTitles(): void
    {
        $this->indexer->index('8.1', [$this->chunk('8.1', 'components/console.rst', 'Installation')]);

        $this->assertSame(["search_document: Page components/console.rst - Installation\n\nInstallation: body of components/console.rst"], $this->vectorizer->texts);
    }

    private function chunk(string $version, string $path, string $sectionTitle): DocumentationChunk
    {
        return new DocumentationChunk(
            $version,
            $path,
            'Page '.$path,
            $sectionTitle,
            $sectionTitle.': body of '.$path,
            \sprintf('https://symfony.com/doc/%s/%s.html', $version, substr($path, 0, -4)),
        );
    }
}
