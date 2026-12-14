<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\InputProcessor;

use App\Chat\Infrastructure\InputProcessor\SlidingWindowInputProcessor;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\Input;
use Symfony\AI\Platform\Message\AssistantMessage;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\MessageInterface;
use Symfony\AI\Platform\Message\UserMessage;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Result\ToolCallResult;
use Symfony\Component\Uid\UuidV7;

final class SlidingWindowInputProcessorTest extends TestCase
{
    public function testKeepsTheWholeChatUnderTheLimit(): void
    {
        $input = $this->input(Message::ofUser('Comment déclarer une route ?'), Message::ofAssistant('Utilise #[Route].'), Message::ofUser('Et avec Doctrine ?'));

        new SlidingWindowInputProcessor(10)->processInput($input);

        $this->assertSame(['Comment déclarer une route ?', 'Utilise #[Route].', 'Et avec Doctrine ?'], $this->texts($input));
    }

    public function testDropsTheToolRoundsOfThePreviousAnswers(): void
    {
        $toolCall = new ToolCall('call_1', 'search_documentation', ['query' => 'declare a route']);
        $input = $this->input(
            Message::ofUser('Comment déclarer une route ?'),
            Message::ofAssistant(new ToolCallResult([$toolCall])),
            Message::ofToolCall($toolCall, 'Use the #[Route] attribute.'),
            Message::ofAssistant('Utilise #[Route].'),
            Message::ofUser('Et avec Doctrine ?'),
        );

        new SlidingWindowInputProcessor(10)->processInput($input);

        $this->assertSame(['Comment déclarer une route ?', 'Utilise #[Route].', 'Et avec Doctrine ?'], $this->texts($input));
    }

    public function testOpensTheWindowOnAUserMessage(): void
    {
        $input = $this->input(
            Message::ofUser('Comment déclarer une route ?'),
            Message::ofAssistant('Utilise #[Route].'),
            Message::ofUser('Et avec Doctrine ?'),
            Message::ofAssistant('Avec #[MapEntity].'),
            Message::ofUser('Montre un exemple.'),
        );

        new SlidingWindowInputProcessor(maxMessages: 4, threshold: 4)->processInput($input);

        $this->assertSame(['Et avec Doctrine ?', 'Avec #[MapEntity].', 'Montre un exemple.'], $this->texts($input));
    }

    public function testLeavesTheChatUntouchedUpToTheThreshold(): void
    {
        $input = $this->input(...$this->exchanges(3));

        new SlidingWindowInputProcessor(maxMessages: 3, threshold: 6)->processInput($input);

        $this->assertSame(['Question 1', 'Réponse 1', 'Question 2', 'Réponse 2', 'Question 3', 'Réponse 3'], $this->texts($input));
    }

    public function testFallsBackToTheWindowBeyondTheThreshold(): void
    {
        $input = $this->input(...[...$this->exchanges(3), Message::ofUser('Question 4')]);

        new SlidingWindowInputProcessor(maxMessages: 3, threshold: 6)->processInput($input);

        $this->assertSame(['Question 3', 'Réponse 3', 'Question 4'], $this->texts($input));
    }

    public function testKeepsTheChatId(): void
    {
        $id = new UuidV7('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b');
        $input = new Input('model', MessageBag::forId($id, Message::ofUser('Salut')));

        new SlidingWindowInputProcessor(10)->processInput($input);

        $this->assertEquals($id, $input->getMessageBag()->getId());
    }

    /**
     * @return MessageInterface[]
     */
    private function exchanges(int $count): array
    {
        $messages = [];
        for ($i = 1; $i <= $count; ++$i) {
            $messages[] = Message::ofUser('Question '.$i);
            $messages[] = Message::ofAssistant('Réponse '.$i);
        }

        return $messages;
    }

    private function input(MessageInterface ...$messages): Input
    {
        return new Input('model', new MessageBag(...$messages));
    }

    /**
     * @return array<string|null>
     */
    private function texts(Input $input): array
    {
        return array_map(static function (MessageInterface $message): ?string {
            self::assertTrue($message instanceof UserMessage || $message instanceof AssistantMessage);

            return $message->asText();
        }, $input->getMessageBag()->getMessages());
    }
}
