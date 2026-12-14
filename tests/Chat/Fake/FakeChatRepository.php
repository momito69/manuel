<?php

declare(strict_types=1);

namespace App\Tests\Chat\Fake;

use App\Chat\Domain\Model\Chat;
use App\Chat\Domain\Port\ChatRepositoryInterface;

final class FakeChatRepository implements ChatRepositoryInterface
{
    /** @var array<string, string> */
    public array $owners = [];
    /** @var array<string, Chat> */
    private array $chats = [];

    public function create(string $id, string $owner, string $title): void
    {
        $createdAt = new \DateTimeImmutable(\sprintf('2026-11-06 10:%02d:00', \count($this->owners) + 1));
        $this->owners[$id] = $owner;
        $this->chats[$id] = new Chat($id, $title, $createdAt, $createdAt);
    }

    public function add(string $owner, string $title = 'New chat'): string
    {
        $id = \sprintf('0195b1a2-6d3e-7c4f-8a9b-%012d', \count($this->owners) + 1);
        $this->create($id, $owner, $title);

        return $id;
    }

    public function exists(string $id, string $owner): bool
    {
        return $owner === ($this->owners[$id] ?? null);
    }

    public function find(string $id): ?Chat
    {
        return isset($this->chats[$id]) ? clone $this->chats[$id] : null;
    }

    public function findBy(string $owner, int $limit, ?string $before = null, ?bool $pinned = null): array
    {
        $chats = array_filter(
            $this->chats,
            fn (Chat $chat): bool => $owner === $this->owners[$chat->id] && (null === $pinned || $pinned === ($chat->pinnedAt instanceof \DateTimeImmutable)),
        );
        usort($chats, true === $pinned
            ? static fn (Chat $a, Chat $b): int => [$b->pinnedAt, $b->id] <=> [$a->pinnedAt, $a->id]
            : static fn (Chat $a, Chat $b): int => $b->id <=> $a->id);
        if (null !== $before && true === $pinned) {
            $cursor = array_search($before, array_map(static fn (Chat $chat): string => $chat->id, $chats), true);
            $chats = false === $cursor ? [] : \array_slice($chats, $cursor + 1);
        } elseif (null !== $before) {
            $chats = array_filter($chats, static fn (Chat $chat): bool => $chat->id < $before);
        }

        return array_map(static fn (Chat $chat): Chat => clone $chat, \array_slice($chats, 0, $limit));
    }

    public function update(Chat $chat): void
    {
        if (isset($this->chats[$chat->id])) {
            $this->chats[$chat->id]->title = $chat->title;
            $this->chats[$chat->id]->pinnedAt = $chat->pinnedAt;
        }
    }

    public function pin(string $id, \DateTimeImmutable $pinnedAt): void
    {
        $this->chats[$id]->pinnedAt = $pinnedAt;
    }

    public function delete(string $id): void
    {
        unset($this->owners[$id], $this->chats[$id]);
    }
}
