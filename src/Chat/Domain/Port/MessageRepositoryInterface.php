<?php

declare(strict_types=1);

namespace App\Chat\Domain\Port;

use App\Chat\Domain\Model\Message;

interface MessageRepositoryInterface
{
    /**
     * @return Message[]
     */
    public function findByChat(string $chatId): array;

    public function deleteByChat(string $chatId): void;
}
