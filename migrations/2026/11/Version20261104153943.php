<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261104153943 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Record the owner of each conversation';
    }

    public function up(Schema $schema): void
    {
        // The conversations created before any user existed get no owner, which no token can match.
        $this->addSql("ALTER TABLE conversation ADD owner VARCHAR(255) DEFAULT '' NOT NULL");
        $this->addSql('ALTER TABLE conversation ALTER owner DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE conversation DROP owner');
    }
}
