<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Command;

use App\Chat\Application\Command\DeleteChatCommand;
use App\Chat\Application\Command\DeleteChatCommandHandler;
use App\Chat\Domain\Enum\Role;
use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Model\Message;
use App\Tests\Chat\Fake\FakeChatRepository;
use App\Tests\Chat\Fake\FakeMessageRepository;
use PHPUnit\Framework\TestCase;

final class DeleteChatCommandHandlerTest extends TestCase
{
    public function testDeletesTheChatAndItsMessages(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');
        $kept = $chats->add('alice', 'New chat');
        $messages = new FakeMessageRepository([
            $id => [$this->message('Comment déclarer une route ?')],
            $kept => [$this->message('Et avec Doctrine ?')],
        ]);

        new DeleteChatCommandHandler($chats, $messages)(new DeleteChatCommand($id));

        $this->assertFalse($chats->exists($id, 'alice'));
        $this->assertSame([], $messages->findByChat($id));
        $this->assertTrue($chats->exists($kept, 'alice'));
        $this->assertCount(1, $messages->findByChat($kept));
    }

    public function testUnknownChatFails(): void
    {
        $handler = new DeleteChatCommandHandler(new FakeChatRepository(), new FakeMessageRepository());

        $this->expectException(ChatNotFoundException::class);

        $handler(new DeleteChatCommand('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b'));
    }

    private function message(string $content): Message
    {
        return new Message('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5f', Role::User, $content, [], new \DateTimeImmutable('2026-11-18 10:00:00'));
    }
}
