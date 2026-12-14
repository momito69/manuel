<?php

declare(strict_types=1);

namespace App\Documentation\Infrastructure\Downloader;

use App\Documentation\Domain\Port\DocumentationDownloaderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\ResponseInterface;

final readonly class GitHubDocumentationDownloader implements DocumentationDownloaderInterface
{
    private string $directory;

    public function __construct(
        private HttpClientInterface $httpClient,
        private Filesystem $filesystem,
        #[Autowire(param: 'kernel.project_dir')]
        string $projectDir,
    ) {
        $this->directory = $projectDir.'/var/documentation';
    }

    public function download(string $version): string
    {
        $response = $this->httpClient->request('GET', \sprintf('https://codeload.github.com/symfony/symfony-docs/tar.gz/refs/heads/%s', $version));
        if (Response::HTTP_NOT_FOUND === $response->getStatusCode()) {
            throw new \RuntimeException(\sprintf('Unknown documentation version "%s".', $version));
        }

        $this->filesystem->mkdir($this->directory);
        $archive = \sprintf('%s/%s.tar.gz', $this->directory, $version);
        $this->saveTo($archive, $response);

        $extracted = \sprintf('%s/%s.extracting', $this->directory, $version);
        $target = \sprintf('%s/%s', $this->directory, $version);
        $this->filesystem->remove([$extracted, $target]);
        new \PharData($archive)->extractTo($extracted);
        $this->filesystem->rename(\sprintf('%s/symfony-docs-%s', $extracted, $version), $target);
        $this->filesystem->remove([$extracted, $archive]);

        return $target;
    }

    private function saveTo(string $path, ResponseInterface $response): void
    {
        $file = fopen($path, 'w');
        if (false === $file) {
            throw new \RuntimeException(\sprintf('Cannot write "%s".', $path));
        }

        foreach ($this->httpClient->stream($response) as $chunk) {
            fwrite($file, $chunk->getContent());
        }
        fclose($file);
    }
}
