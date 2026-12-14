<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Query;

use App\Chat\Application\Query\GetChatQuery;
use App\Chat\Application\Query\GetChatQueryHandler;
use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Tests\Chat\Fake\FakeChatRepository;
use PHPUnit\Framework\TestCase;

final class GetChatQueryHandlerTest extends TestCase
{
    public function testReturnsTheChat(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'Routing');

        $chat = new GetChatQueryHandler($chats)(new GetChatQuery($id));

        $this->assertEquals($chats->find($id), $chat);
        $this->assertSame('Routing', $chat->title);
    }

    public function testUnknownChatFails(): void
    {
        $this->expectException(ChatNotFoundException::class);

        new GetChatQueryHandler(new FakeChatRepository())(new GetChatQuery('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b'));
    }
}
