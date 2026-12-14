<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261126154520 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Give a chat a title';
    }

    public function up(Schema $schema): void
    {
        $this->addSql("ALTER TABLE chat ADD title VARCHAR(255) DEFAULT 'New chat' NOT NULL");
        $this->addSql('ALTER TABLE chat ALTER title DROP DEFAULT');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE chat DROP title');
    }
}
