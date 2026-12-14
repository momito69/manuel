<?php

declare(strict_types=1);

namespace App\Chat\Domain\Port;

use App\Chat\Domain\Model\Chat;

interface ChatRepositoryInterface
{
    public function create(string $id, string $owner, string $title): void;

    public function exists(string $id, string $owner): bool;

    public function find(string $id): ?Chat;

    /**
     * Lists the chats newest first, or the pinned ones only, most recently pinned first.
     *
     * @param ?bool $pinned true for the pinned chats only, false for the others, null for all
     *
     * @return Chat[]
     */
    public function findBy(string $owner, int $limit, ?string $before = null, ?bool $pinned = null): array;

    public function update(Chat $chat): void;

    public function delete(string $id): void;
}
