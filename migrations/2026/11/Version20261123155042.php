<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

final class Version20261123155042 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Rename the conversation tables to chat, keeping their rows';
    }

    public function up(Schema $schema): void
    {
        $this->addSql('ALTER TABLE conversation RENAME TO chat');
        $this->addSql('ALTER TABLE chat RENAME CONSTRAINT conversation_pkey TO chat_pkey');
        $this->addSql('ALTER TABLE ai_conversation RENAME TO ai_chat');
        $this->addSql('ALTER TABLE ai_chat RENAME CONSTRAINT ai_conversation_pkey TO ai_chat_pkey');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('ALTER TABLE ai_chat RENAME CONSTRAINT ai_chat_pkey TO ai_conversation_pkey');
        $this->addSql('ALTER TABLE ai_chat RENAME TO ai_conversation');
        $this->addSql('ALTER TABLE chat RENAME CONSTRAINT chat_pkey TO conversation_pkey');
        $this->addSql('ALTER TABLE chat RENAME TO conversation');
    }
}
