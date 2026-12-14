<?php

declare(strict_types=1);

namespace App\Chat\Domain\Port;

use App\Chat\Domain\Exception\AssistantUnavailableException;
use App\Chat\Domain\Exception\ChatConflictException;
use App\Chat\Domain\Model\Reply;

interface AssistantInterface
{
    /**
     * @throws AssistantUnavailableException
     * @throws ChatConflictException
     */
    public function reply(string $chatId, string $messageId, string $content): Reply;
}
