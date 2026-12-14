<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261210130555 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Drop the HNSW index of the documentation embeddings, so a search sorts the chunks of its version by exact distance';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('DROP INDEX ai_documentation_embedding_idx');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('CREATE INDEX ai_documentation_embedding_idx ON ai_documentation USING hnsw (embedding vector_cosine_ops)');
    }
}
