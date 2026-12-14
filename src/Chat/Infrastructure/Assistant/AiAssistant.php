<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Assistant;

use App\Chat\Domain\Exception\AssistantUnavailableException;
use App\Chat\Domain\Exception\ChatConflictException;
use App\Chat\Domain\Model\Reply;
use App\Chat\Domain\Port\AssistantInterface;
use App\Chat\Domain\Port\ClockInterface;
use App\Chat\Infrastructure\Mapper\SourceMapper;
use App\Chat\Infrastructure\Repository\AiMessageRepository;
use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Exception\ConflictException;
use Symfony\AI\Agent\Exception\MaxIterationsExceededException;
use Symfony\AI\Agent\Execution\ExecutionInterface;
use Symfony\AI\Platform\Exception\RateLimitExceededException;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Uid\UuidV7;

final readonly class AiAssistant implements AssistantInterface
{
    public function __construct(
        #[Target('default')]
        private AgentInterface $agent,
        private ClockInterface $clock,
    ) {
    }

    public function reply(string $chatId, string $messageId, string $content): Reply
    {
        $question = Message::ofUser($content)->withId(UuidV7::fromString($messageId));
        $question->getMetadata()->add(AiMessageRepository::CREATED_AT, $this->clock->now()->format(\DateTimeInterface::RFC3339_EXTENDED));

        try {
            $execution = $this->agent->call(MessageBag::forId(UuidV7::fromString($chatId), $question));

            return new Reply($this->getContent($execution), SourceMapper::map($execution->getMetadata()->get('sources')));
        } catch (MaxIterationsExceededException) {
            return new Reply(null);
        } catch (ConflictException $exception) {
            throw new ChatConflictException(\sprintf('Another message was added to the chat "%s" meanwhile.', $chatId), previous: $exception);
        } catch (RateLimitExceededException $exception) {
            throw new AssistantUnavailableException('The language model is rate limited.', previous: $exception);
        }
    }

    private function getContent(ExecutionInterface $execution): string
    {
        $content = $execution->getContent();
        if (!\is_string($content)) {
            throw new \UnexpectedValueException(\sprintf('The agent must answer with text, %s given.', get_debug_type($content)));
        }

        return $content;
    }
}
