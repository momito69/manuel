<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Fake;

use App\Documentation\Domain\Port\DocumentationDownloaderInterface;

final class FakeDocumentationDownloader implements DocumentationDownloaderInterface
{
    public ?string $lastVersion = null;

    public function __construct(
        private readonly string $path,
    ) {
    }

    public function download(string $version): string
    {
        $this->lastVersion = $version;

        return $this->path;
    }
}
