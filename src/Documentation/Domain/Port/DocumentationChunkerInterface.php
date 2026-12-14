<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Port;

use App\Documentation\Domain\Model\DocumentationChunk;

interface DocumentationChunkerInterface
{
    /**
     * @return iterable<DocumentationChunk>
     */
    public function chunk(string $path, string $version): iterable;
}
