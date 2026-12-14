<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\Repository;

use App\Chat\Domain\Enum\Role;
use App\Chat\Domain\Model\Message as ChatMessage;
use App\Chat\Domain\Model\Source;
use App\Chat\Infrastructure\Repository\AiMessageRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\MessageStore\InMemoryMessageStore;
use Symfony\AI\Agent\Toolbox\Source\Source as AgentSource;
use Symfony\AI\Agent\Toolbox\Source\SourceCollection;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\MessageInterface;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Result\ToolCallResult;
use Symfony\Component\Uid\Factory\MockUuidFactory;
use Symfony\Component\Uid\UuidV7;

final class AiMessageRepositoryTest extends TestCase
{
    private const string CHAT_ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';

    private InMemoryMessageStore $store;
    private AiMessageRepository $messages;

    protected function setUp(): void
    {
        $this->store = new InMemoryMessageStore();
        $this->messages = new AiMessageRepository($this->store);
    }

    public function testListsTheQuestionsAndAnswersInOrderWithoutTheToolRounds(): void
    {
        $toolCall = new ToolCall('call_1', 'search_documentation', ['query' => 'declare a route']);
        $this->save(
            Message::ofUser('Comment déclarer une route ?'),
            Message::ofAssistant(new ToolCallResult([$toolCall])),
            Message::ofToolCall($toolCall, 'Use the #[Route] attribute.'),
            Message::ofAssistant('Utilise #[Route].'),
            Message::ofUser('Et avec Doctrine ?'),
        );

        $messages = $this->messages->findByChat(self::CHAT_ID);

        $this->assertSame([Role::User, Role::Assistant, Role::User], array_map(static fn (ChatMessage $message): Role => $message->role, $messages));
        $this->assertSame(['Comment déclarer une route ?', 'Utilise #[Route].', 'Et avec Doctrine ?'], array_map(static fn (ChatMessage $message): string => $message->content, $messages));
    }

    public function testAQuestionLeftUnansweredShowsAlone(): void
    {
        $toolCall = new ToolCall('call_1', 'search_documentation', ['query' => 'everything']);
        $this->save(
            Message::ofUser('Comment déclarer une route ?'),
            Message::ofAssistant('Utilise #[Route].'),
            Message::ofUser('Comment tout faire ?'),
            Message::ofAssistant(new ToolCallResult([$toolCall])),
            Message::ofToolCall($toolCall, 'Search limit reached.'),
        );

        $messages = $this->messages->findByChat(self::CHAT_ID);

        $this->assertSame([Role::User, Role::Assistant, Role::User], array_map(static fn (ChatMessage $message): Role => $message->role, $messages));
        $this->assertSame(['Comment déclarer une route ?', 'Utilise #[Route].', 'Comment tout faire ?'], array_map(static fn (ChatMessage $message): string => $message->content, $messages));
    }

    public function testKeepsTheIdAndTheDateOfEachMessage(): void
    {
        $question = Message::ofUser('Salut');
        $this->save($question);

        [$message] = $this->messages->findByChat(self::CHAT_ID);

        $this->assertSame($question->getId()->toRfc4122(), $message->id);
        $this->assertEquals($question->getId()->getDateTime(), $message->createdAt);
    }

    public function testAMessageIsDatedByTheServerWhateverItsId(): void
    {
        $question = Message::ofUser('Salut')->withId(new MockUuidFactory(['016f5e66-e800-7000-8000-000000000001'])->timeBased()->create());
        $question->getMetadata()->add('created_at', '2026-11-27T09:00:00+00:00');
        $this->save($question);

        [$message] = $this->messages->findByChat(self::CHAT_ID);

        $this->assertEquals(new \DateTimeImmutable('2026-11-27T09:00:00+00:00'), $message->createdAt);
    }

    #[DataProvider('unreadableDates')]
    public function testAMessageWithAnUnreadableDateIsDatedByItsId(mixed $createdAt): void
    {
        $question = Message::ofUser('Salut');
        $question->getMetadata()->add('created_at', $createdAt);
        $this->save($question);

        [$message] = $this->messages->findByChat(self::CHAT_ID);

        $this->assertEquals($question->getId()->getDateTime(), $message->createdAt);
    }

    /** @return iterable<string, array{mixed}> */
    public static function unreadableDates(): iterable
    {
        yield 'not a date' => ['yesterday at noon-ish'];
        yield 'not a string' => [1795783566];
    }

    public function testListsTheSourcesOfAnAnswerOnce(): void
    {
        $answer = Message::ofAssistant('Utilise #[Route].');
        $answer->getMetadata()->add('sources', new SourceCollection([
            new AgentSource('Routing', 'https://symfony.com/doc/8.1/routing.html', 'Use the #[Route] attribute.'),
            new AgentSource('Routing', 'https://symfony.com/doc/8.1/routing.html', 'Route parameters.'),
        ]));
        $this->save(Message::ofUser('Comment déclarer une route ?'), $answer);

        [$question, $reply] = $this->messages->findByChat(self::CHAT_ID);

        $this->assertSame([], $question->sources);
        $this->assertEquals([new Source('Routing', 'https://symfony.com/doc/8.1/routing.html')], $reply->sources);
    }

    public function testAnUnknownChatHasNoMessage(): void
    {
        $this->assertSame([], $this->messages->findByChat(self::CHAT_ID));
    }

    public function testDeletesTheMessagesOfOneChatOnly(): void
    {
        $other = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5c';
        $this->save(Message::ofUser('Comment déclarer une route ?'));
        $this->store->save(MessageBag::forId(UuidV7::fromString($other), Message::ofUser('Et avec Doctrine ?')));

        $this->messages->deleteByChat(self::CHAT_ID);

        $this->assertSame([], $this->messages->findByChat(self::CHAT_ID));
        $this->assertCount(1, $this->messages->findByChat($other));
    }

    private function save(MessageInterface ...$messages): void
    {
        $this->store->save(MessageBag::forId(UuidV7::fromString(self::CHAT_ID), ...$messages));
    }
}
