<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Infrastructure;

use App\Documentation\Infrastructure\Indexer\PgVectorDocumentationIndexer;
use App\Documentation\Infrastructure\Searcher\PgVectorDocumentationSearcher;
use App\Tests\Documentation\Fake\FakeVectorizer;
use Doctrine\DBAL\Connection;
use Symfony\AI\Store\Bridge\Postgres\Metric;
use Symfony\AI\Store\Bridge\Postgres\StoreFactory;
use Symfony\AI\Store\Indexer\DocumentIndexer;
use Symfony\AI\Store\Indexer\DocumentProcessor;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Uid\Factory\MockUuidFactory;

abstract class PgVectorTestCase extends KernelTestCase
{
    private const string TABLE = 'ai_documentation';
    private const int MAX_CHUNKS_PER_TEST = 100;

    protected Connection $connection;
    protected FakeVectorizer $vectorizer;
    protected PgVectorDocumentationIndexer $indexer;
    protected PgVectorDocumentationSearcher $searcher;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->connection = static::getContainer()->get(Connection::class);
        $this->connection->executeStatement('TRUNCATE '.self::TABLE);

        $this->vectorizer = new FakeVectorizer();
        $store = StoreFactory::createStoreFromDbal($this->connection, self::TABLE, metric: Metric::Cosine);
        $this->indexer = new PgVectorDocumentationIndexer($this->connection, new DocumentIndexer(new DocumentProcessor($this->vectorizer, $store)), new MockUuidFactory(array_map(
            static fn (int $i): string => \sprintf('019a0000-0000-7000-8000-%012d', $i),
            range(1, self::MAX_CHUNKS_PER_TEST),
        )), self::TABLE);
        $this->searcher = new PgVectorDocumentationSearcher($this->vectorizer, $store, $this->connection, self::TABLE);
    }

    // As on the full table, where the planner prefers an index yielding the rows in distance order
    protected function preferIndexOrderedByDistance(): void
    {
        $this->connection->executeStatement('SET LOCAL enable_sort = off');
    }

    protected function rows(string $version): int
    {
        $count = $this->connection->fetchOne('SELECT count(*) FROM '.self::TABLE." WHERE metadata->>'version' = ?", [$version]);
        \assert(\is_int($count));

        return $count;
    }
}
