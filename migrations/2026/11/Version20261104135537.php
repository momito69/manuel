<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261104135537 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create the ai_conversation message store table';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE TABLE ai_conversation (id VARCHAR(36) NOT NULL, version VARCHAR(36) NOT NULL, messages TEXT NOT NULL, updated_at INT NOT NULL, PRIMARY KEY (id))');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE ai_conversation');
    }
}
