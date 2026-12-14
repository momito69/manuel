<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\Repository;

use App\Chat\Domain\Model\Chat;
use App\Chat\Infrastructure\Entity\Chat as ChatEntity;
use App\Chat\Infrastructure\Repository\DoctrineChatRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Uid\Factory\MockUuidFactory;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Uid\UuidV7;

final class DoctrineChatRepositoryTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $entityManager;
    private DoctrineChatRepository $chats;
    private MockUuidFactory $uuids;

    protected function setUp(): void
    {
        $this->uuids = new MockUuidFactory([
            UuidV7::fromString('019ac000-0000-7000-8000-000000000001'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000002'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000003'),
        ]);
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::mockTime(new \DateTimeImmutable('2026-11-24 09:00:00+00:00'));
        $this->chats = new DoctrineChatRepository(
            $this->entityManager,
            self::getContainer()->get(ObjectMapperInterface::class),
        );
        $this->entityManager->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->entityManager->getConnection()->rollBack();
        parent::tearDown();
    }

    public function testCreatesAChatUnderTheGivenId(): void
    {
        $this->chats->create('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5c', 'alice', 'Routing');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $chat = $this->chats->find('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5c');

        $this->assertSame('Routing', $chat?->title);
        $this->assertEquals(new \DateTimeImmutable('2026-11-24 09:00:00+00:00'), $chat->createdAt);
        $this->assertTrue($this->chats->exists('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5c', 'alice'));
    }

    public function testACreatedChatExistsForItsOwner(): void
    {
        $id = $this->create('alice');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertTrue($this->chats->exists($id, 'alice'));
    }

    public function testAChatDoesNotExistForAnotherUser(): void
    {
        $id = $this->create('alice');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertFalse($this->chats->exists($id, 'bob'));
    }

    public function testAnUnknownChatDoesNotExist(): void
    {
        $this->assertFalse($this->chats->exists('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b', 'alice'));
    }

    public function testListsTheChatsOfAnOwnerNewestFirst(): void
    {
        $owner = 'alice';
        $first = $this->create($owner);
        $this->create('bob');
        $last = $this->create($owner);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertSame([$last, $first], array_map(static fn (Chat $chat): string => $chat->id, $this->chats->findBy($owner, 20)));
    }

    public function testFindsAChatById(): void
    {
        $id = $this->create('alice');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $chat = $this->chats->find($id);

        $this->assertSame($id, $chat?->id);
        $this->assertSame('New chat', $chat->title);
        $this->assertNull($this->chats->find('0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b'));
    }

    public function testACreatedChatTakesBothDatesFromTheClockOfDoctrine(): void
    {
        self::mockTime(new \DateTimeImmutable('2026-11-24 10:00:00+00:00'));
        $id = $this->create('alice');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $chat = $this->chats->find($id);

        $this->assertEquals(new \DateTimeImmutable('2026-11-24 10:00:00+00:00'), $chat?->createdAt);
        $this->assertEquals(new \DateTimeImmutable('2026-11-24 10:00:00+00:00'), $chat?->updatedAt);
    }

    public function testAnUpdateWritesTheTitleAndThePinRecordsTheLastChangeAndKeepsTheCreationDate(): void
    {
        $owner = 'alice';
        $id = $this->create($owner);
        $this->entityManager->flush();
        $this->entityManager->clear();
        self::mockTime(new \DateTimeImmutable('2026-11-25 11:00:00+00:00'));

        $this->chats->update(new Chat($id, 'Renamed', new \DateTimeImmutable('2020-01-01 00:00:00+00:00'), new \DateTimeImmutable('2020-01-01 00:00:00+00:00'), new \DateTimeImmutable('2026-11-25 10:00:00+00:00')));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertEquals(new Chat($id, 'Renamed', new \DateTimeImmutable('2026-11-24 09:00:00+00:00'), new \DateTimeImmutable('2026-11-25 11:00:00+00:00'), new \DateTimeImmutable('2026-11-25 10:00:00+00:00')), $this->chats->find($id));
    }

    public function testAnUpdateThatChangesNothingKeepsTheLastChange(): void
    {
        $id = $this->create('alice');
        $this->entityManager->flush();
        $this->entityManager->clear();
        self::mockTime(new \DateTimeImmutable('2026-11-25 11:00:00+00:00'));
        $chat = $this->chats->find($id);
        $this->assertInstanceOf(Chat::class, $chat);

        $this->chats->update($chat);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertEquals(new \DateTimeImmutable('2026-11-24 09:00:00+00:00'), $this->chats->find($id)?->updatedAt);
    }

    public function testAnUpdateThatChangesNothingOnAPinnedChatKeepsTheLastChange(): void
    {
        $id = $this->create('alice');
        self::mockTime(new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));
        $this->pin($id, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));
        self::mockTime(new \DateTimeImmutable('2026-11-25 11:00:00+00:00'));
        $chat = $this->chats->find($id);
        $this->assertInstanceOf(Chat::class, $chat);

        $this->chats->update(new Chat($chat->id, $chat->title, $chat->createdAt, $chat->updatedAt, new \DateTimeImmutable('2026-11-25 10:00:00+00:00')));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertEquals(new \DateTimeImmutable('2026-11-25 10:00:00+00:00'), $this->chats->find($id)?->updatedAt);
    }

    public function testAnOwnerWithoutChatGetsAnEmptyList(): void
    {
        $this->assertSame([], $this->chats->findBy('carol', 20));
    }

    public function testPagesTheChatsOfAnOwnerAfterACursor(): void
    {
        $owner = 'alice';
        $first = $this->create($owner);
        $second = $this->create($owner);
        $third = $this->create($owner);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $firstPage = $this->chats->findBy($owner, 2);
        $nextPage = $this->chats->findBy($owner, 2, $firstPage[1]->id);

        $this->assertSame([$third, $second], array_map(static fn (Chat $chat): string => $chat->id, $firstPage));
        $this->assertSame([$first], array_map(static fn (Chat $chat): string => $chat->id, $nextPage));
    }

    public function testTheIdOrdersTheChatsCreatedTheSameSecond(): void
    {
        $owner = 'alice';
        foreach (['0195b1a2-6d3e-7c4f-8a9b-000000000001', '0195b1a2-6d3e-7c4f-8a9b-000000000002', '0195b1a2-6d3e-7c4f-8a9b-000000000003'] as $id) {
            $this->entityManager->persist(new ChatEntity(Uuid::fromString($id), $owner, 'New chat'));
        }
        $this->entityManager->flush();
        $this->entityManager->clear();

        $page = $this->chats->findBy($owner, 20, '0195b1a2-6d3e-7c4f-8a9b-000000000003');

        $this->assertSame(['0195b1a2-6d3e-7c4f-8a9b-000000000002', '0195b1a2-6d3e-7c4f-8a9b-000000000001'], array_map(static fn (Chat $chat): string => $chat->id, $page));
    }

    public function testADeletedChatNoLongerExists(): void
    {
        $id = $this->create('alice');
        $kept = $this->create('alice');
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->chats->delete($id);
        $this->entityManager->flush();
        $this->entityManager->clear();

        $this->assertFalse($this->chats->exists($id, 'alice'));
        $this->assertTrue($this->chats->exists($kept, 'alice'));
    }

    public function testPinsAChatAtTheTimeGivenWithItsTimeZone(): void
    {
        $owner = 'alice';
        $id = $this->create($owner);
        $kept = $this->create($owner);

        $this->pin($id, new \DateTimeImmutable('2026-11-25 15:00:00+01:00'));

        $listed = $this->chats->findBy($owner, 20);
        $this->assertSame([$kept, $id], array_map(static fn (Chat $chat): string => $chat->id, $listed));
        $this->assertNull($listed[0]->pinnedAt);
        $this->assertSame(new \DateTimeImmutable('2026-11-25 14:00:00+00:00')->getTimestamp(), $listed[1]->pinnedAt?->getTimestamp());
    }

    public function testPagesThePinnedChatsMostRecentlyPinnedFirst(): void
    {
        $owner = 'alice';
        $chats = [
            '0195b1a2-6d3e-7c4f-8a9b-000000000011' => '2026-11-25 10:00:00+00:00',
            '0195b1a2-6d3e-7c4f-8a9b-000000000012' => '2026-11-25 09:00:00+00:00',
            '0195b1a2-6d3e-7c4f-8a9b-000000000013' => '2026-11-25 09:00:00+00:00',
            '0195b1a2-6d3e-7c4f-8a9b-000000000014' => null,
        ];
        foreach ($chats as $id => $pinnedAt) {
            $this->entityManager->persist(new ChatEntity(Uuid::fromString($id), $owner, 'New chat', null === $pinnedAt ? null : new \DateTimeImmutable($pinnedAt)));
        }
        $this->entityManager->persist(new ChatEntity(Uuid::fromString('0195b1a2-6d3e-7c4f-8a9b-000000000015'), 'bob', 'New chat', new \DateTimeImmutable('2026-11-24 09:00:00+00:00')));
        $this->entityManager->flush();
        $this->entityManager->clear();

        $firstPage = $this->chats->findBy($owner, 2, pinned: true);
        $nextPage = $this->chats->findBy($owner, 2, $firstPage[1]->id, true);

        $this->assertSame(['0195b1a2-6d3e-7c4f-8a9b-000000000011', '0195b1a2-6d3e-7c4f-8a9b-000000000013'], array_map(static fn (Chat $chat): string => $chat->id, $firstPage));
        $this->assertSame(['0195b1a2-6d3e-7c4f-8a9b-000000000012'], array_map(static fn (Chat $chat): string => $chat->id, $nextPage));
    }

    public function testThePinnedPagingEndsWhenTheCursorIsNoLongerPinned(): void
    {
        $owner = 'alice';
        $older = $this->create($owner);
        $newer = $this->create($owner);
        $this->pin($older, new \DateTimeImmutable('2026-11-25 09:00:00+00:00'));
        $this->pin($newer, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));
        $firstPage = $this->chats->findBy($owner, 1, pinned: true);
        $this->assertSame([$newer], array_map(static fn (Chat $chat): string => $chat->id, $firstPage));

        $this->unpin($newer);

        $this->assertSame([], $this->chats->findBy($owner, 1, $newer, true));
    }

    public function testAPinnedCursorOfAnotherOwnerGivesAnEmptyPage(): void
    {
        $owner = 'alice';
        $mine = $this->create($owner);
        $theirs = $this->create('bob');
        $this->pin($mine, new \DateTimeImmutable('2026-11-25 09:00:00+00:00'));
        $this->pin($theirs, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));

        $this->assertSame([], $this->chats->findBy($owner, 20, $theirs, true));
    }

    public function testAllTheChatsAreListedByDateWhateverTheirPin(): void
    {
        $owner = 'alice';
        $first = $this->create($owner);
        $pinned = $this->create($owner);
        $last = $this->create($owner);
        $this->pin($pinned, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));

        $firstPage = $this->chats->findBy($owner, 2);

        $this->assertSame([$last, $pinned], array_map(static fn (Chat $chat): string => $chat->id, $firstPage));
        $this->assertSame([$first], array_map(static fn (Chat $chat): string => $chat->id, $this->chats->findBy($owner, 2, $firstPage[1]->id)));
    }

    public function testKeepsThePinnedChatsOrTheOthersOnly(): void
    {
        $owner = 'alice';
        $first = $this->create($owner);
        $pinned = $this->create($owner);
        $last = $this->create($owner);
        $this->pin($pinned, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));

        $firstPage = $this->chats->findBy($owner, 1, pinned: false);

        $this->assertSame([$pinned], array_map(static fn (Chat $chat): string => $chat->id, $this->chats->findBy($owner, 20, pinned: true)));
        $this->assertSame([$last], array_map(static fn (Chat $chat): string => $chat->id, $firstPage));
        $this->assertSame([$first], array_map(static fn (Chat $chat): string => $chat->id, $this->chats->findBy($owner, 1, $firstPage[0]->id, false)));
    }

    public function testAnUnpinnedChatGoesBackToItsPlaceByDate(): void
    {
        $owner = 'alice';
        $first = $this->create($owner);
        $second = $this->create($owner);
        $third = $this->create($owner);
        $this->pin($second, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));

        $this->unpin($second);

        $this->assertSame([$third, $second, $first], array_map(static fn (Chat $chat): string => $chat->id, $this->chats->findBy($owner, 20)));
    }

    private function create(string $owner): string
    {
        $id = $this->uuids->create()->toRfc4122();
        $this->chats->create($id, $owner, 'New chat');

        return $id;
    }

    private function pin(string $id, \DateTimeImmutable $pinnedAt): void
    {
        $this->entityManager->flush();
        $chat = $this->chats->find($id);
        $this->assertInstanceOf(Chat::class, $chat);
        $chat->pinnedAt = $pinnedAt;
        $this->chats->update($chat);
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    private function unpin(string $id): void
    {
        $this->entityManager->flush();
        $chat = $this->chats->find($id);
        $this->assertInstanceOf(Chat::class, $chat);
        $chat->pinnedAt = null;
        $this->chats->update($chat);
        $this->entityManager->flush();
        $this->entityManager->clear();
    }
}
