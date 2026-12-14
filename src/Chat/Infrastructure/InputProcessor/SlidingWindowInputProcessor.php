<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\InputProcessor;

use Symfony\AI\Agent\Attribute\AsInputProcessor;
use Symfony\AI\Agent\Input;
use Symfony\AI\Agent\InputProcessorInterface;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\UserMessage;

#[AsInputProcessor('ai.agent.default')]
final readonly class SlidingWindowInputProcessor implements InputProcessorInterface
{
    public function __construct(
        private int $maxMessages = 10,
        private int $threshold = 20,
    ) {
    }

    public function processInput(Input $input): void
    {
        $chat = $input->getMessageBag();
        // The previous answers already carry what their searches found, their tool rounds would only fill the context.
        $messages = $chat->withoutToolMessages()->getMessages();
        // Cutting only beyond the threshold keeps the history, and the prompt cache of the provider, stable over several turns.
        if (\count($messages) > $this->threshold) {
            $messages = \array_slice($messages, -$this->maxMessages);
            // A window opening on an answer would show the model a reply to a question it cannot see.
            while ([] !== $messages && !$messages[0] instanceof UserMessage) {
                array_shift($messages);
            }
        }

        $window = MessageBag::forId($chat->getId(), ...$messages);
        $window->getMetadata()->set($chat->getMetadata()->all());
        $input->setMessageBag($window);
    }
}
