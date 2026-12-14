<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261124092337 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Index the chats of an owner in the order they are paged';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('CREATE INDEX chat_owner_id_idx ON chat (owner, id)');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX chat_owner_id_idx');
    }
}
