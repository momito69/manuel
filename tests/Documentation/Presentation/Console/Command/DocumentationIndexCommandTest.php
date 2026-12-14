<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Presentation\Console\Command;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Infrastructure\Chunker\RstDocumentationChunker;
use App\Documentation\Infrastructure\Downloader\GitHubDocumentationDownloader;
use App\Documentation\Infrastructure\Indexer\PgVectorDocumentationIndexer;
use App\Tests\Documentation\Fake\FakeDocumentationChunker;
use App\Tests\Documentation\Fake\FakeDocumentationDownloader;
use App\Tests\Documentation\Fake\FakeDocumentationIndexer;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;

final class DocumentationIndexCommandTest extends KernelTestCase
{
    private FakeDocumentationDownloader $downloader;
    private FakeDocumentationChunker $chunker;
    private FakeDocumentationIndexer $indexer;
    private ApplicationTester $tester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();

        $this->downloader = new FakeDocumentationDownloader('/var/documentation/tree');
        $this->chunker = new FakeDocumentationChunker([
            new DocumentationChunk('8.1', 'index.rst', 'Symfony', 'Symfony', 'Intro', 'https://symfony.com/doc/8.1/index.html'),
            new DocumentationChunk('8.1', 'setup.rst', 'Setup', 'Installing', 'Run composer', 'https://symfony.com/doc/8.1/setup.html'),
        ]);
        $this->indexer = new FakeDocumentationIndexer();
        self::getContainer()->set(GitHubDocumentationDownloader::class, $this->downloader);
        self::getContainer()->set(RstDocumentationChunker::class, $this->chunker);
        self::getContainer()->set(PgVectorDocumentationIndexer::class, $this->indexer);

        // CommandTester would skip Application::doRun(), where the container's argument resolver, and with it #[MapInput] validation, is set.
        $application = new Application($kernel);
        $application->setAutoExit(false);
        $this->tester = new ApplicationTester($application);
    }

    public function testIndexesTheRequestedVersion(): void
    {
        $status = $this->tester->run(['command' => 'app:documentation:index', 'version' => '8.1']);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertStringContainsString('2 chunks indexed for Symfony 8.1', $this->tester->getDisplay());
        $this->assertSame('8.1', $this->downloader->lastVersion);
        $this->assertSame('/var/documentation/tree', $this->chunker->lastPath);
        $this->assertArrayHasKey('8.1', $this->indexer->indexed);
    }

    public function testRequiresAVersion(): void
    {
        $status = $this->tester->run(['command' => 'app:documentation:index']);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString('Not enough arguments (missing: "version")', $this->tester->getDisplay());
        $this->assertNull($this->downloader->lastVersion);
        $this->assertSame([], $this->indexer->indexed);
    }

    #[TestWith(['latest'])]
    #[TestWith(['8.1/../../etc'])]
    #[TestWith(["8.1\n"])]
    public function testRejectsAMalformedVersion(string $version): void
    {
        $status = $this->tester->run(['command' => 'app:documentation:index', 'version' => $version]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString('version: This value is not valid.', $this->tester->getDisplay());
        $this->assertNull($this->downloader->lastVersion);
    }
}
