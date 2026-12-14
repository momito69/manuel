<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261126135629 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Record when a chat was last changed';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE chat ADD updated_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL');
        // The time of an unpin was never kept: the pin, else the creation, is the last change known.
        $this->addSql('UPDATE chat SET updated_at = COALESCE(pinned_at, created_at)');
        $this->addSql('ALTER TABLE chat ALTER updated_at SET NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE chat DROP updated_at');
    }
}
