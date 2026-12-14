<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20260929000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the ai_documentation pgvector table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE EXTENSION IF NOT EXISTS vector');
        $this->addSql('CREATE TABLE ai_documentation (id UUID PRIMARY KEY, metadata JSONB, embedding vector(768) NOT NULL)');
        $this->addSql('CREATE INDEX ai_documentation_embedding_idx ON ai_documentation USING hnsw (embedding vector_cosine_ops)');
        $this->addSql("CREATE INDEX ai_documentation_version_idx ON ai_documentation ((metadata->>'version'))");
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE ai_documentation');
    }
}
