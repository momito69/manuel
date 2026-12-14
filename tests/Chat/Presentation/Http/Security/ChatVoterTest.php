<?php

declare(strict_types=1);

namespace App\Tests\Chat\Presentation\Http\Security;

use App\Chat\Presentation\Http\Security\ChatVoter;
use App\Tests\Chat\Fake\FakeChatRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class ChatVoterTest extends TestCase
{
    #[DataProvider('attributes')]
    public function testTheOwnerMayAccessTheirChat(string $attribute): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');

        $this->assertSame(VoterInterface::ACCESS_GRANTED, new ChatVoter($chats)->vote($this->tokenOf('alice'), $id, [$attribute]));
    }

    #[DataProvider('attributes')]
    public function testAnotherUserMayNotAccessTheChat(string $attribute): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');

        $this->assertSame(VoterInterface::ACCESS_DENIED, new ChatVoter($chats)->vote($this->tokenOf('bob'), $id, [$attribute]));
    }

    #[DataProvider('attributes')]
    public function testAnUnknownChatMayNotBeAccessed(string $attribute): void
    {
        $voter = new ChatVoter(new FakeChatRepository());

        $this->assertSame(VoterInterface::ACCESS_DENIED, $voter->vote($this->tokenOf('alice'), '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b', [$attribute]));
    }

    #[DataProvider('attributes')]
    public function testAnAnonymousUserMayNotAccessAChat(string $attribute): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');

        $this->assertSame(VoterInterface::ACCESS_DENIED, new ChatVoter($chats)->vote(new NullToken(), $id, [$attribute]));
    }

    /** @return iterable<string, array{string}> */
    public static function attributes(): iterable
    {
        yield 'edit' => [ChatVoter::EDIT];
        yield 'view' => [ChatVoter::VIEW];
    }

    public function testAbstainsOnOtherAttributes(): void
    {
        $chats = new FakeChatRepository();
        $id = $chats->add('alice', 'New chat');

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, new ChatVoter($chats)->vote($this->tokenOf('alice'), $id, ['ROLE_USER']));
    }

    private function tokenOf(string $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken(new InMemoryUser($user, null), 'api');
    }
}
