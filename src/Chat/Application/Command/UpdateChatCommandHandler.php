<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Port\ChatRepositoryInterface;
use App\Chat\Domain\Port\ClockInterface;
use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class UpdateChatCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private ChatRepositoryInterface $chatRepository,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(UpdateChatCommand $command): void
    {
        $chat = $this->chatRepository->find($command->id)
            ?? throw new ChatNotFoundException(\sprintf('The chat "%s" does not exist.', $command->id));

        $chat->title = $command->title;
        $chat->pinnedAt = $command->pinned ? ($chat->pinnedAt ?? $this->clock->now()) : null;
        $this->chatRepository->update($chat);
    }
}
