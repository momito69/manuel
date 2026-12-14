<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Application\Command;

use App\Documentation\Application\Command\IndexDocumentationCommand;
use App\Documentation\Application\Command\IndexDocumentationCommandHandler;
use App\Documentation\Domain\Model\DocumentationChunk;
use App\Tests\Documentation\Fake\FakeDocumentationChunker;
use App\Tests\Documentation\Fake\FakeDocumentationDownloader;
use App\Tests\Documentation\Fake\FakeDocumentationIndexer;
use PHPUnit\Framework\TestCase;

final class IndexDocumentationCommandHandlerTest extends TestCase
{
    private FakeDocumentationDownloader $downloader;
    private FakeDocumentationChunker $chunker;
    private FakeDocumentationIndexer $indexer;
    private IndexDocumentationCommandHandler $handler;

    /** @var DocumentationChunk[] */
    private array $chunks;

    protected function setUp(): void
    {
        $this->chunks = [
            new DocumentationChunk('8.1', 'index.rst', 'Symfony', 'Symfony', 'Intro', 'https://symfony.com/doc/8.1/index.html'),
            new DocumentationChunk('8.1', 'setup.rst', 'Setup', 'Installing', 'Run composer', 'https://symfony.com/doc/8.1/setup.html#installing'),
        ];
        $this->downloader = new FakeDocumentationDownloader('/var/documentation/8.1');
        $this->chunker = new FakeDocumentationChunker($this->chunks);
        $this->indexer = new FakeDocumentationIndexer();
        $this->handler = new IndexDocumentationCommandHandler($this->downloader, $this->chunker, $this->indexer);
    }

    public function testDownloadsTheVersionThenIndexesItsChunks(): void
    {
        $count = ($this->handler)(new IndexDocumentationCommand('8.1'));

        $this->assertSame(2, $count);
        $this->assertSame('8.1', $this->downloader->lastVersion);
        $this->assertSame('/var/documentation/8.1', $this->chunker->lastPath);
        $this->assertSame('8.1', $this->chunker->lastVersion);
        $this->assertSame(['8.1' => $this->chunks], $this->indexer->indexed);
    }
}
