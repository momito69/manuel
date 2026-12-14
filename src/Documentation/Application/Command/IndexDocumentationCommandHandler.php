<?php

declare(strict_types=1);

namespace App\Documentation\Application\Command;

use App\Documentation\Domain\Port\DocumentationChunkerInterface;
use App\Documentation\Domain\Port\DocumentationDownloaderInterface;
use App\Documentation\Domain\Port\DocumentationIndexerInterface;
use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class IndexDocumentationCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private DocumentationDownloaderInterface $downloader,
        private DocumentationChunkerInterface $chunker,
        private DocumentationIndexerInterface $indexer,
    ) {
    }

    public function __invoke(IndexDocumentationCommand $command): int
    {
        $path = $this->downloader->download($command->version);

        return $this->indexer->index($command->version, $this->chunker->chunk($path, $command->version));
    }
}
