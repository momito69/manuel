<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Query;

use App\Chat\Application\Query\ListChatsQuery;
use App\Chat\Application\Query\ListChatsQueryHandler;
use App\Chat\Domain\Model\Chat;
use App\Tests\Chat\Fake\FakeChatRepository;
use PHPUnit\Framework\TestCase;

final class ListChatsQueryHandlerTest extends TestCase
{
    public function testListsTheChatsOfTheUserNewestFirst(): void
    {
        $chats = new FakeChatRepository();
        $first = $chats->add('alice');
        $chats->add('bob');
        $last = $chats->add('alice');

        $page = new ListChatsQueryHandler($chats)(new ListChatsQuery('alice', 20));

        $this->assertSame([$last, $first], $this->ids($page->chats));
        $this->assertNull($page->next);
    }

    public function testAFullPagePointsToTheFollowingOne(): void
    {
        $chats = new FakeChatRepository();
        $chats->add('alice');
        $second = $chats->add('alice');
        $third = $chats->add('alice');

        $page = new ListChatsQueryHandler($chats)(new ListChatsQuery('alice', 2));

        $this->assertSame([$third, $second], $this->ids($page->chats));
        $this->assertSame($second, $page->next);
    }

    public function testTheCursorResumesAfterTheLastChatSeen(): void
    {
        $chats = new FakeChatRepository();
        $first = $chats->add('alice');
        $chats->add('alice');
        $handler = new ListChatsQueryHandler($chats);
        $firstPage = $handler(new ListChatsQuery('alice', 1));

        $page = $handler(new ListChatsQuery('alice', 1, $firstPage->next));

        $this->assertSame([$first], $this->ids($page->chats));
        $this->assertNull($page->next);
    }

    public function testAPageExactlyAsLongAsTheLimitIsTheLastOne(): void
    {
        $chats = new FakeChatRepository();
        $chats->add('alice');
        $chats->add('alice');

        $this->assertNull(new ListChatsQueryHandler($chats)(new ListChatsQuery('alice', 2))->next);
    }

    public function testPagesThePinnedChatsMostRecentlyPinnedFirst(): void
    {
        $chats = new FakeChatRepository();
        $older = $chats->add('alice');
        $newer = $chats->add('alice');
        $recent = $chats->add('alice');
        $chats->pin($newer, new \DateTimeImmutable('2026-11-25 09:00:00+00:00'));
        $chats->pin($older, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));
        $handler = new ListChatsQueryHandler($chats);

        $firstPage = $handler(new ListChatsQuery('alice', 1, pinned: true));
        $nextPage = $handler(new ListChatsQuery('alice', 1, $firstPage->next, true));

        $this->assertSame([$older], $this->ids($firstPage->chats));
        $this->assertSame([$newer], $this->ids($nextPage->chats));
        $this->assertNull($nextPage->next);
        $this->assertSame([$recent, $newer, $older], $this->ids($handler(new ListChatsQuery('alice', 20))->chats));
    }

    public function testKeepsThePinnedChatsOrTheOthersOnly(): void
    {
        $chats = new FakeChatRepository();
        $older = $chats->add('alice');
        $newer = $chats->add('alice');
        $recent = $chats->add('alice');
        $first = $chats->add('alice');
        $chats->pin($newer, new \DateTimeImmutable('2026-11-25 09:00:00+00:00'));
        $chats->pin($older, new \DateTimeImmutable('2026-11-25 10:00:00+00:00'));
        $handler = new ListChatsQueryHandler($chats);

        $this->assertSame([$older, $newer], $this->ids($handler(new ListChatsQuery('alice', 20, pinned: true))->chats));
        $this->assertSame([$first, $recent], $this->ids($handler(new ListChatsQuery('alice', 20, pinned: false))->chats));
    }

    public function testAUserWithoutChatGetsAnEmptyPage(): void
    {
        $chats = new FakeChatRepository();
        $chats->add('alice');

        $page = new ListChatsQueryHandler($chats)(new ListChatsQuery('bob', 20));

        $this->assertSame([], $page->chats);
        $this->assertNull($page->next);
    }

    /**
     * @param Chat[] $chats
     *
     * @return string[]
     */
    private function ids(array $chats): array
    {
        return array_map(static fn (Chat $chat): string => $chat->id, $chats);
    }
}
