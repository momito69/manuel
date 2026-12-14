<?php

declare(strict_types=1);

namespace App\Chat\Application\Query;

use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Model\Chat;
use App\Chat\Domain\Port\ChatRepositoryInterface;
use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class GetChatQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private ChatRepositoryInterface $chatRepository,
    ) {
    }

    /**
     * @throws ChatNotFoundException
     */
    public function __invoke(GetChatQuery $query): Chat
    {
        return $this->chatRepository->find($query->id) ?? throw new ChatNotFoundException(\sprintf('The chat "%s" does not exist.', $query->id));
    }
}
