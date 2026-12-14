<?php

declare(strict_types=1);

namespace App\Documentation\Infrastructure\Indexer;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Domain\Port\DocumentationIndexerInterface;
use Doctrine\DBAL\Connection;
use Symfony\AI\Store\Document\Metadata;
use Symfony\AI\Store\Document\TextDocument;
use Symfony\AI\Store\IndexerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Uid\Factory\UuidFactory;

final readonly class PgVectorDocumentationIndexer implements DocumentationIndexerInterface
{
    public function __construct(
        private Connection $connection,
        #[Target('documentation')]
        private IndexerInterface $indexer,
        private UuidFactory $uuidFactory,
        #[Autowire(param: 'app.documentation.table')]
        private string $table,
    ) {
    }

    public function index(string $version, iterable $chunks): int
    {
        $this->connection->executeStatement(
            \sprintf("DELETE FROM %s WHERE metadata->>'version' = :version", $this->table),
            ['version' => $version],
        );

        $documents = $this->toTextDocuments($chunks);
        $this->indexer->index($documents);

        return $documents->getReturn();
    }

    /**
     * @param iterable<DocumentationChunk> $chunks
     *
     * @return \Generator<int, TextDocument, mixed, int>
     */
    private function toTextDocuments(iterable $chunks): \Generator
    {
        $count = 0;

        foreach ($chunks as $chunk) {
            if ('' === trim($chunk->content)) {
                continue;
            }

            yield new TextDocument(
                $this->uuidFactory->create()->toRfc4122(),
                \sprintf("search_document: %s - %s\n\n%s", $chunk->pageTitle, $chunk->sectionTitle, $chunk->content),
                new Metadata([
                    'version' => $chunk->version,
                    'path' => $chunk->path,
                    'page_title' => $chunk->pageTitle,
                    'section_title' => $chunk->sectionTitle,
                    'url' => $chunk->url,
                    Metadata::KEY_TEXT => $chunk->content,
                ]),
            );
            ++$count;
        }

        return $count;
    }
}
