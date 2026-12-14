<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Command;

use App\Chat\Application\Command\UpdateChatCommand;
use App\Chat\Application\Command\UpdateChatCommandHandler;
use App\Chat\Domain\Exception\ChatNotFoundException;
use App\Chat\Domain\Model\Chat;
use App\Tests\Chat\Fake\FakeChatRepository;
use App\Tests\Chat\Fake\FakeClock;
use PHPUnit\Framework\TestCase;

final class UpdateChatCommandHandlerTest extends TestCase
{
    public function testRenamesTheChatAndKeepsTheSpacesAroundTheTitle(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');
        $kept = $chats->add('alice', 'New chat');

        new UpdateChatCommandHandler($chats, new FakeClock(new \DateTimeImmutable('2026-11-26 10:00:00+00:00')))(new UpdateChatCommand($id, '  Routing  ', false));

        $chat = $chats->find($id);
        $this->assertInstanceOf(Chat::class, $chat);
        $this->assertSame('  Routing  ', $chat->title);
        $this->assertNull($chat->pinnedAt);
        $this->assertSame('New chat', $chats->find($kept)?->title);
    }

    public function testPinsTheChatNowAndKeepsItsTitle(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'Routing');
        $kept = $chats->add('alice', 'New chat');
        $clock = new FakeClock(new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));

        new UpdateChatCommandHandler($chats, $clock)(new UpdateChatCommand($id, 'Routing', true));

        $chat = $chats->find($id);
        $this->assertInstanceOf(Chat::class, $chat);
        $this->assertSame('Routing', $chat->title);
        $this->assertEquals($clock->now, $chat->pinnedAt);
        $this->assertNull($chats->find($kept)?->pinnedAt);
    }

    public function testPinningAPinnedChatAgainKeepsItsFirstPinTime(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');
        $firstPin = new \DateTimeImmutable('2026-11-25 10:00:00+00:00');
        $chats->pin($id, $firstPin);

        new UpdateChatCommandHandler($chats, new FakeClock(new \DateTimeImmutable('2026-11-26 10:00:00+00:00')))(new UpdateChatCommand($id, 'New chat', true));

        $this->assertEquals($firstPin, $chats->find($id)?->pinnedAt);
    }

    public function testRenamingAPinnedChatKeepsItsPin(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');
        $pinnedAt = new \DateTimeImmutable('2026-11-25 09:00:00+00:00');
        $chats->pin($id, $pinnedAt);

        new UpdateChatCommandHandler($chats, new FakeClock(new \DateTimeImmutable('2026-11-26 10:00:00+00:00')))(new UpdateChatCommand($id, 'Routing', true));

        $chat = $chats->find($id);
        $this->assertInstanceOf(Chat::class, $chat);
        $this->assertSame('Routing', $chat->title);
        $this->assertEquals($pinnedAt, $chat->pinnedAt);
    }

    public function testUnpinsTheChatAndKeepsItsTitle(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'Routing');
        $chats->pin($id, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));

        new UpdateChatCommandHandler($chats, new FakeClock(new \DateTimeImmutable('2026-11-26 10:00:00+00:00')))(new UpdateChatCommand($id, 'Routing', false));

        $chat = $chats->find($id);
        $this->assertInstanceOf(Chat::class, $chat);
        $this->assertSame('Routing', $chat->title);
        $this->assertNull($chat->pinnedAt);
    }

    public function testUnknownChatFails(): void
    {
        $handler = new UpdateChatCommandHandler(new FakeChatRepository(), new FakeClock(new \DateTimeImmutable('2026-11-25 10:00:00+00:00')));

        $this->expectException(ChatNotFoundException::class);

        $handler(new UpdateChatCommand('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b', 'Routing', true));
    }
}
