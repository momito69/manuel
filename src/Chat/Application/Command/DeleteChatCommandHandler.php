<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Model\Chat;
use App\Chat\Domain\Port\ChatRepositoryInterface;
use App\Chat\Domain\Port\MessageRepositoryInterface;
use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class DeleteChatCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private ChatRepositoryInterface $chatRepository,
        private MessageRepositoryInterface $messageRepository,
    ) {
    }

    public function __invoke(DeleteChatCommand $command): void
    {
        if (!$this->chatRepository->find($command->id) instanceof Chat) {
            throw new ChatNotFoundException(\sprintf('The chat "%s" does not exist.', $command->id));
        }

        $this->messageRepository->deleteByChat($command->id);
        $this->chatRepository->delete($command->id);
    }
}
