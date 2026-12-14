<?php

declare(strict_types=1);

namespace App\Chat\Application\Query;

use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Model\Message;
use App\Chat\Domain\Port\ChatRepositoryInterface;
use App\Chat\Domain\Port\MessageRepositoryInterface;
use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class ListMessagesQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private ChatRepositoryInterface $chatRepository,
        private MessageRepositoryInterface $messageRepository,
    ) {
    }

    /**
     * @return Message[]
     */
    public function __invoke(ListMessagesQuery $query): array
    {
        if (!$this->chatRepository->exists($query->id, $query->owner)) {
            throw new ChatNotFoundException(\sprintf('The chat "%s" does not exist.', $query->id));
        }

        return $this->messageRepository->findByChat($query->id);
    }
}
