<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

use App\Chat\Domain\Enum\Role;
use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Exception\MessageConflictException;
use App\Chat\Domain\Model\Message;
use App\Chat\Domain\Model\Reply;
use App\Chat\Domain\Port\AssistantInterface;
use App\Chat\Domain\Port\ChatRepositoryInterface;
use App\Chat\Domain\Port\MessageRepositoryInterface;
use App\Shared\Application\Command\CommandHandlerInterface;

final readonly class CreateMessageCommandHandler implements CommandHandlerInterface
{
    public function __construct(
        private ChatRepositoryInterface $chatRepository,
        private AssistantInterface $assistant,
        private MessageRepositoryInterface $messageRepository,
    ) {
    }

    /**
     * @throws MessageConflictException
     */
    public function __invoke(CreateMessageCommand $command): Reply
    {
        if (!$this->chatRepository->exists($command->chatId, $command->owner)) {
            throw new ChatNotFoundException(\sprintf('The chat "%s" does not exist.', $command->chatId));
        }

        $messages = array_values($this->messageRepository->findByChat($command->chatId));
        $position = array_find_key($messages, static fn (Message $message): bool => $message->id === strtolower($command->id));
        if (null === $position) {
            return $this->assistant->reply($command->chatId, $command->id, $command->content);
        }

        $question = $messages[$position];
        $after = \array_slice($messages, $position + 1);
        $nextQuestion = array_find_key($after, static fn (Message $message): bool => Role::User === $message->role);
        // A search may leave a first answer before the final one: the reply is the last one before the next question.
        $reply = array_last(\array_slice($after, 0, $nextQuestion));
        if (Role::User !== $question->role || $question->content !== $command->content || (null === $reply && null !== $nextQuestion)) {
            throw new MessageConflictException(\sprintf('The id "%s" cannot be used in the chat "%s".', $command->id, $command->chatId));
        }

        return null === $reply
            ? $this->assistant->reply($command->chatId, $command->id, $command->content)
            : new Reply($reply->content, $reply->sources);
    }
}
