<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Port;

interface DocumentationDownloaderInterface
{
    public function download(string $version): string;
}
