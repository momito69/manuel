<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Infrastructure\Downloader;

use App\Documentation\Infrastructure\Downloader\GitHubDocumentationDownloader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class GitHubDocumentationDownloaderTest extends TestCase
{
    private Filesystem $filesystem;
    private string $workspace;
    private string $directory;

    protected function setUp(): void
    {
        $this->filesystem = new Filesystem();
        $this->workspace = \sprintf('%s/%s', sys_get_temp_dir(), uniqid('manuel-docs-', true));
        $this->directory = $this->workspace.'/var/documentation';
    }

    protected function tearDown(): void
    {
        $this->filesystem->remove($this->workspace);
    }

    public function testExtractsTheTarballIntoTheVersionDirectory(): void
    {
        $response = new MockResponse($this->tarball());
        $downloader = $this->downloader($response);

        $path = $downloader->download('8.1');

        $this->assertSame('GET', $response->getRequestMethod());
        $this->assertSame('https://codeload.github.com/symfony/symfony-docs/tar.gz/refs/heads/8.1', $response->getRequestUrl());
        $this->assertSame($this->directory.'/8.1', $path);
        $this->assertFileExists($path.'/index.rst');
        $this->assertFileExists($path.'/components/console.rst');
        $this->assertFileDoesNotExist($this->directory.'/8.1.tar.gz');
        $this->assertDirectoryDoesNotExist($this->directory.'/8.1.extracting');
    }

    public function testReplacesAPreviousDownloadOfTheSameVersion(): void
    {
        $this->filesystem->dumpFile($this->directory.'/8.1/stale.rst', 'old');
        $downloader = $this->downloader(new MockResponse($this->tarball()));

        $path = $downloader->download('8.1');

        $this->assertFileDoesNotExist($path.'/stale.rst');
        $this->assertFileExists($path.'/index.rst');
    }

    public function testRejectsAnUnknownVersion(): void
    {
        $downloader = $this->downloader(new MockResponse('', ['http_code' => 404]));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Unknown documentation version "9.9"');

        $downloader->download('9.9');
    }

    private function downloader(MockResponse $response): GitHubDocumentationDownloader
    {
        return new GitHubDocumentationDownloader(new MockHttpClient($response), $this->filesystem, $this->workspace);
    }

    private function tarball(): string
    {
        $build = $this->workspace.'/build';
        $this->filesystem->mirror(__DIR__.'/../../Fixture/docs', \sprintf('%s/symfony-docs-%s', $build, '8.1'));

        $tar = new \PharData($this->workspace.'/docs.tar');
        $tar->buildFromDirectory($build);
        $tar->compress(\Phar::GZ);

        return (string) file_get_contents($this->workspace.'/docs.tar.gz');
    }
}
