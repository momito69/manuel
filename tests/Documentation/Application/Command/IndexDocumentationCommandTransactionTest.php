<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Application\Command;

use App\Documentation\Application\Command\IndexDocumentationCommand;
use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Infrastructure\Chunker\RstDocumentationChunker;
use App\Documentation\Infrastructure\Downloader\GitHubDocumentationDownloader;
use App\Documentation\Infrastructure\Indexer\PgVectorDocumentationIndexer;
use App\Shared\Application\Port\CommandBusInterface;
use App\Tests\Documentation\Fake\FakeDocumentationChunker;
use App\Tests\Documentation\Fake\FakeDocumentationDownloader;
use App\Tests\Documentation\Infrastructure\PgVectorTestCase;

final class IndexDocumentationCommandTransactionTest extends PgVectorTestCase
{
    public function testAFailedRebuildKeepsThePreviousIndex(): void
    {
        $this->indexer->index('8.1', [
            $this->chunk('index.rst', 'Intro'),
            $this->chunk('index.rst', 'Getting Started'),
            $this->chunk('setup.rst', 'Installing'),
        ]);

        $chunks = (function (): \Generator {
            yield $this->chunk('index.rst', 'New intro');
            throw new \RuntimeException('Malformed RST.');
        })();
        self::getContainer()->set(GitHubDocumentationDownloader::class, new FakeDocumentationDownloader('/var/documentation/8.1'));
        self::getContainer()->set(RstDocumentationChunker::class, new FakeDocumentationChunker($chunks));
        self::getContainer()->set(PgVectorDocumentationIndexer::class, $this->indexer);

        try {
            self::getContainer()->get(CommandBusInterface::class)->command(new IndexDocumentationCommand('8.1'));
            self::fail('The rebuild must fail.');
        } catch (\Throwable $e) {
            $this->assertStringContainsString('Malformed RST.', $e->getMessage());
        }

        $this->assertSame(3, $this->rows('8.1'));
    }

    private function chunk(string $path, string $sectionTitle): DocumentationChunk
    {
        return new DocumentationChunk('8.1', $path, 'Page '.$path, $sectionTitle, $sectionTitle.': body', 'https://symfony.com/doc/8.1/index.html');
    }
}
