<?php

declare(strict_types=1);

namespace App\Tests\Chat\Fake;

use App\Chat\Domain\Model\Message;
use App\Chat\Domain\Port\MessageRepositoryInterface;

final class FakeMessageRepository implements MessageRepositoryInterface
{
    /**
     * @param array<string, Message[]> $messages
     */
    public function __construct(
        public array $messages = [],
    ) {
    }

    public function findByChat(string $chatId): array
    {
        return $this->messages[$chatId] ?? [];
    }

    public function deleteByChat(string $chatId): void
    {
        unset($this->messages[$chatId]);
    }
}
