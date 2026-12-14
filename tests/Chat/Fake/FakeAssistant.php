<?php

declare(strict_types=1);

namespace App\Tests\Chat\Fake;

use App\Chat\Domain\Model\Reply;
use App\Chat\Domain\Port\AssistantInterface;

final class FakeAssistant implements AssistantInterface
{
    public ?string $lastChatId = null;
    public ?string $lastMessage = null;
    public ?string $lastMessageId = null;

    public function __construct(
        public Reply $reply,
        public ?\Throwable $failure = null,
    ) {
    }

    public function reply(string $chatId, string $messageId, string $content): Reply
    {
        $this->lastChatId = $chatId;
        $this->lastMessageId = $messageId;
        $this->lastMessage = $content;
        if ($this->failure instanceof \Throwable) {
            throw $this->failure;
        }

        return $this->reply;
    }
}
