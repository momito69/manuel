<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Command;

use App\Chat\Application\Command\CreateChatCommand;
use App\Chat\Application\Command\CreateChatCommandHandler;
use App\Chat\Domain\Exception\ChatConflictException;
use App\Tests\Chat\Fake\FakeChatRepository;
use PHPUnit\Framework\TestCase;

final class CreateChatCommandHandlerTest extends TestCase
{
    private const string ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';

    public function testCreatesAChatUnderTheGivenIdWithItsTitleForItsOwner(): void
    {
        $chats = new FakeChatRepository();

        $created = new CreateChatCommandHandler($chats)(new CreateChatCommand(self::ID, 'alice', 'Routing basics'));

        $this->assertTrue($created);
        $this->assertSame([self::ID => 'alice'], $chats->owners);
        $this->assertSame('Routing basics', $chats->find(self::ID)?->title);
    }

    public function testCreatingAChatAgainCreatesNothingAndLeavesItAsItIs(): void
    {
        $chats = new FakeChatRepository();
        $handler = new CreateChatCommandHandler($chats);
        $handler(new CreateChatCommand(self::ID, 'alice', 'New chat'));
        $chats->pin(self::ID, new \DateTimeImmutable('2026-11-25 09:00:00+00:00'));
        $before = $chats->find(self::ID);

        $created = $handler(new CreateChatCommand(self::ID, 'alice', 'Another title'));

        $this->assertFalse($created);
        $this->assertSame([self::ID => 'alice'], $chats->owners);
        $this->assertEquals($before, $chats->find(self::ID));
    }

    public function testTheIdOfAChatOfAnotherUserIsRefused(): void
    {
        $chats = new FakeChatRepository();
        $handler = new CreateChatCommandHandler($chats);
        $handler(new CreateChatCommand(self::ID, 'alice', 'Routing'));

        try {
            $handler(new CreateChatCommand(self::ID, 'bob', 'Mine'));
            self::fail('The creation was expected to be refused.');
        } catch (ChatConflictException $exception) {
            $this->assertStringNotContainsString('Routing', $exception->getMessage());
            $this->assertStringNotContainsString('alice', $exception->getMessage());
        }

        $this->assertSame([self::ID => 'alice'], $chats->owners);
        $this->assertSame('Routing', $chats->find(self::ID)?->title);
    }
}
