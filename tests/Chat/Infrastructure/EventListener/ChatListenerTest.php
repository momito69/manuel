<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\EventListener;

use App\Chat\Infrastructure\Clock\SymfonyClock;
use App\Chat\Infrastructure\Entity\Chat;
use App\Chat\Infrastructure\EventListener\ChatListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Uid\Uuid;

final class ChatListenerTest extends KernelTestCase
{
    public function testANewChatIsCreatedAndLastChangedAtTheSameInstant(): void
    {
        $chat = new Chat(Uuid::fromString('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5c'), 'alice', 'Routing');
        $listener = new ChatListener(new SymfonyClock(new MockClock('2026-11-24 09:00:59+00:00')));

        $listener->prePersist(new PrePersistEventArgs($chat, self::getContainer()->get(EntityManagerInterface::class)));

        $this->assertEquals(new \DateTimeImmutable('2026-11-24 09:00:59+00:00'), $chat->createdAt);
        $this->assertSame($chat->createdAt, $chat->updatedAt);
    }
}
