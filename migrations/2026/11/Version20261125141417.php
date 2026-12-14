<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261125141417 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Store the chat dates with their time zone and record when a chat is pinned';
    }

    public function up(Schema $schema): void
    {
        // The dates written so far are in UTC, the time zone of the application.
        $this->addSql("ALTER TABLE chat ALTER created_at TYPE TIMESTAMP(0) WITH TIME ZONE USING created_at AT TIME ZONE 'UTC'");
        $this->addSql('ALTER TABLE chat ADD pinned_at TIMESTAMP(0) WITH TIME ZONE DEFAULT NULL');
        $this->addSql('CREATE INDEX chat_owner_pinned_at_idx ON chat (owner, pinned_at, id) WHERE pinned_at IS NOT NULL');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP INDEX chat_owner_pinned_at_idx');
        $this->addSql('ALTER TABLE chat DROP pinned_at');
        $this->addSql("ALTER TABLE chat ALTER created_at TYPE TIMESTAMP(0) WITHOUT TIME ZONE USING created_at AT TIME ZONE 'UTC'");
    }
}
