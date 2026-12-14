<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Command;

use App\Chat\Application\Command\CreateMessageCommand;
use App\Chat\Application\Command\CreateMessageCommandHandler;
use App\Chat\Domain\Enum\Role;
use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Exception\MessageConflictException;
use App\Chat\Domain\Model\Message;
use App\Chat\Domain\Model\Reply;
use App\Chat\Domain\Model\Source;
use App\Tests\Chat\Fake\FakeAssistant;
use App\Tests\Chat\Fake\FakeChatRepository;
use App\Tests\Chat\Fake\FakeMessageRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CreateMessageCommandHandlerTest extends TestCase
{
    private const string MESSAGE_ID = '019ac000-0000-7000-8000-000000000001';
    private const string REPLY_ID = '019ac000-0000-7000-8000-000000000002';
    private const string OTHER_ID = '019ac000-0000-7000-8000-000000000003';

    public function testRepliesToTheMessageWithinItsChat(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');
        $assistant = new FakeAssistant(new Reply('Utilise #[Route].'));

        $reply = new CreateMessageCommandHandler($chats, $assistant, new FakeMessageRepository())(new CreateMessageCommand($id, self::MESSAGE_ID, 'alice', 'Comment déclarer une route ?'));

        $this->assertEquals(new Reply('Utilise #[Route].'), $reply);
        $this->assertSame($id, $assistant->lastChatId);
        $this->assertSame(self::MESSAGE_ID, $assistant->lastMessageId);
        $this->assertSame('Comment déclarer une route ?', $assistant->lastMessage);
    }

    public function testSendingAMessageAgainReturnsTheStoredReply(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice');
        $assistant = new FakeAssistant(new Reply('Ignoré'));
        $messages = new FakeMessageRepository([$id => [
            $this->message(self::MESSAGE_ID, Role::User, 'Comment déclarer une route ?'),
            $this->message(self::REPLY_ID, Role::Assistant, 'Utilise #[Route].', [new Source('Routing', 'https://symfony.com/doc/8.1/routing.html')]),
        ]]);

        $reply = new CreateMessageCommandHandler($chats, $assistant, $messages)(new CreateMessageCommand($id, strtoupper(self::MESSAGE_ID), 'alice', 'Comment déclarer une route ?'));

        $this->assertEquals(new Reply('Utilise #[Route].', [new Source('Routing', 'https://symfony.com/doc/8.1/routing.html')]), $reply);
        $this->assertNull($assistant->lastMessage);
    }

    public function testSendingAMessageAgainReturnsTheLastAnswerBeforeTheNextQuestion(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice');
        $assistant = new FakeAssistant(new Reply('Ignoré'));
        $messages = new FakeMessageRepository([$id => [
            $this->message(self::MESSAGE_ID, Role::User, 'Comment déclarer une route ?'),
            $this->message(self::REPLY_ID, Role::Assistant, 'Je cherche dans la documentation.'),
            $this->message(self::OTHER_ID, Role::Assistant, 'Utilise #[Route].'),
            $this->message('019ac000-0000-7000-8000-000000000004', Role::User, 'Et avec Doctrine ?'),
            $this->message('019ac000-0000-7000-8000-000000000005', Role::Assistant, 'Avec #[MapEntity].'),
        ]]);

        $reply = new CreateMessageCommandHandler($chats, $assistant, $messages)(new CreateMessageCommand($id, self::MESSAGE_ID, 'alice', 'Comment déclarer une route ?'));

        $this->assertEquals(new Reply('Utilise #[Route].'), $reply);
        $this->assertNull($assistant->lastMessage);
    }

    public function testSendingAgainAQuestionLeftUnansweredAsksTheAssistant(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice');
        $assistant = new FakeAssistant(new Reply('Utilise #[Route].'));
        $messages = new FakeMessageRepository([$id => [$this->message(self::MESSAGE_ID, Role::User, 'Comment déclarer une route ?')]]);

        $reply = new CreateMessageCommandHandler($chats, $assistant, $messages)(new CreateMessageCommand($id, self::MESSAGE_ID, 'alice', 'Comment déclarer une route ?'));

        $this->assertEquals(new Reply('Utilise #[Route].'), $reply);
        $this->assertSame(self::MESSAGE_ID, $assistant->lastMessageId);
    }

    #[DataProvider('takenIds')]
    public function testAnIdOfAnotherMessageOfTheChatIsAConflict(string $taken, string $content): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice');
        $assistant = new FakeAssistant(new Reply('Ignoré'));
        $messages = new FakeMessageRepository([$id => [
            $this->message(self::MESSAGE_ID, Role::User, 'Comment déclarer une route ?'),
            $this->message(self::REPLY_ID, Role::Assistant, 'Utilise #[Route].'),
            $this->message(self::OTHER_ID, Role::User, 'Comment tout faire ?'),
            $this->message('019ac000-0000-7000-8000-000000000004', Role::User, 'Et avec Doctrine ?'),
        ]]);

        try {
            new CreateMessageCommandHandler($chats, $assistant, $messages)(new CreateMessageCommand($id, $taken, 'alice', $content));
            self::fail('The id was expected to conflict.');
        } catch (MessageConflictException) {
            $this->assertNull($assistant->lastMessage);
        }
    }

    /** @return iterable<string, array{string, string}> */
    public static function takenIds(): iterable
    {
        yield 'id of a question, other content' => [self::MESSAGE_ID, 'Comment mettre une page en cache ?'];
        yield 'id of a reply' => [self::REPLY_ID, 'Utilise #[Route].'];
        yield 'id of an unanswered question followed by another' => [self::OTHER_ID, 'Comment tout faire ?'];
    }

    public function testTheIdOfTheLastReplyIsAConflict(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice');
        $assistant = new FakeAssistant(new Reply('Ignoré'));
        $messages = new FakeMessageRepository([$id => [
            $this->message(self::MESSAGE_ID, Role::User, 'Comment déclarer une route ?'),
            $this->message(self::REPLY_ID, Role::Assistant, 'Utilise #[Route].'),
        ]]);

        $this->expectException(MessageConflictException::class);

        try {
            new CreateMessageCommandHandler($chats, $assistant, $messages)(new CreateMessageCommand($id, self::REPLY_ID, 'alice', 'Utilise #[Route].'));
        } finally {
            $this->assertNull($assistant->lastMessage);
        }
    }

    public function testAnIdUsedInAnotherChatAsksTheAssistant(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice');
        $other = $chats->add('alice');
        $assistant = new FakeAssistant(new Reply('Utilise #[Route].'));
        $messages = new FakeMessageRepository([$other => [
            $this->message(self::MESSAGE_ID, Role::User, 'Comment déclarer une route ?'),
            $this->message(self::REPLY_ID, Role::Assistant, 'Ignoré'),
        ]]);

        $reply = new CreateMessageCommandHandler($chats, $assistant, $messages)(new CreateMessageCommand($id, self::MESSAGE_ID, 'alice', 'Comment déclarer une route ?'));

        $this->assertEquals(new Reply('Utilise #[Route].'), $reply);
        $this->assertSame($id, $assistant->lastChatId);
    }

    public function testAnAskedQuestionLeavesTheLastChangeOfTheChat(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');
        $before = $chats->find($id);

        new CreateMessageCommandHandler($chats, new FakeAssistant(new Reply('Utilise #[Route].')), new FakeMessageRepository())(new CreateMessageCommand($id, self::MESSAGE_ID, 'alice', 'Salut'));

        $this->assertEquals($before, $chats->find($id));
    }

    public function testUnknownChatFailsBeforeAskingTheAssistant(): void
    {
        $assistant = new FakeAssistant(new Reply('Ignoré'));
        $handler = new CreateMessageCommandHandler(new FakeChatRepository(), $assistant, new FakeMessageRepository());

        try {
            $handler(new CreateMessageCommand('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b', self::MESSAGE_ID, 'alice', 'Salut'));
            self::fail('The chat was expected to be unknown.');
        } catch (ChatNotFoundException) {
            $this->assertNull($assistant->lastMessage);
        }
    }

    public function testChatOfAnotherUserFailsAsAnUnknownOne(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');
        $assistant = new FakeAssistant(new Reply('Ignoré'));

        $this->expectException(ChatNotFoundException::class);

        new CreateMessageCommandHandler($chats, $assistant, new FakeMessageRepository())(new CreateMessageCommand($id, self::MESSAGE_ID, 'bob', 'Salut'));
    }

    /** @param Source[] $sources */
    private function message(string $id, Role $role, string $content, array $sources = []): Message
    {
        return new Message($id, $role, $content, $sources, new \DateTimeImmutable('2026-11-27 09:00:00+00:00'));
    }
}
