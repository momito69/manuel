<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

use App\Chat\Domain\Exception\ChatConflictException;
use App\Chat\Domain\Model\Chat;
use App\Chat\Domain\Port\ChatRepositoryInterface;
use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class CreateChatCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private ChatRepositoryInterface $chatRepository,
    ) {
    }

    /**
     * @throws ChatConflictException
     */
    public function __invoke(CreateChatCommand $command): bool
    {
        if ($this->chatRepository->exists($command->id, $command->owner)) {
            return false;
        }
        if ($this->chatRepository->find($command->id) instanceof Chat) {
            throw new ChatConflictException(\sprintf('The id "%s" cannot be used.', $command->id));
        }

        $this->chatRepository->create($command->id, $command->owner, $command->title);

        return true;
    }
}
