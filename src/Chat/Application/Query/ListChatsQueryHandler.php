<?php

declare(strict_types=1);

namespace App\Chat\Application\Query;

use App\Chat\Domain\Model\ChatPage;
use App\Chat\Domain\Port\ChatRepositoryInterface;
use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class ListChatsQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private ChatRepositoryInterface $chatRepository,
    ) {
    }

    public function __invoke(ListChatsQuery $query): ChatPage
    {
        // One chat more than the page tells whether a following page exists.
        $chats = array_values($this->chatRepository->findBy($query->owner, $query->limit + 1, $query->before, $query->pinned));
        if (\count($chats) <= $query->limit) {
            return new ChatPage($chats, null);
        }

        $chats = \array_slice($chats, 0, $query->limit);

        return new ChatPage($chats, $chats[$query->limit - 1]->id);
    }
}
