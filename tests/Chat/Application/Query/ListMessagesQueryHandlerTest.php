<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Query;

use App\Chat\Application\Query\ListMessagesQuery;
use App\Chat\Application\Query\ListMessagesQueryHandler;
use App\Chat\Domain\Enum\Role;
use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Model\Message;
use App\Tests\Chat\Fake\FakeChatRepository;
use App\Tests\Chat\Fake\FakeMessageRepository;
use PHPUnit\Framework\TestCase;

final class ListMessagesQueryHandlerTest extends TestCase
{
    public function testListsTheMessagesOfTheChat(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice');
        $messages = [new Message('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b', Role::User, 'Salut', [], new \DateTimeImmutable('2026-11-06 10:00:00'))];

        $list = new ListMessagesQueryHandler($chats, new FakeMessageRepository([$id => $messages]))(new ListMessagesQuery($id, 'alice'));

        $this->assertSame($messages, $list);
    }

    public function testUnknownChatFails(): void
    {
        $this->expectException(ChatNotFoundException::class);

        new ListMessagesQueryHandler(new FakeChatRepository(), new FakeMessageRepository())(new ListMessagesQuery('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b', 'alice'));
    }

    public function testChatOfAnotherUserFailsAsAnUnknownOne(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice');

        $this->expectException(ChatNotFoundException::class);

        new ListMessagesQueryHandler($chats, new FakeMessageRepository())(new ListMessagesQuery($id, 'bob'));
    }
}
