<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Query;

use App\Chat\Application\Query\ListChatsQuery;
use App\Shared\Application\Port\QueryBusInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\ValidationFailedException;

final class ListChatsQueryTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, int, ?string, string}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'blank owner' => ['', 20, null, 'owner'];
        yield 'owner too long' => [str_repeat('a', 256), 20, null, 'owner'];
        yield 'empty page' => ['alice', 0, null, 'limit'];
        yield 'page too long' => ['alice', 101, null, 'limit'];
        yield 'cursor not a chat id' => ['alice', 20, 'abc', 'before'];
    }

    #[DataProvider('invalidQueries')]
    public function testTheBusRejectsAnInvalidQueryWhateverItsSender(string $owner, int $limit, ?string $before, string $property): void
    {
        try {
            self::getContainer()->get(QueryBusInterface::class)->query(new ListChatsQuery($owner, $limit, $before));
            self::fail('The query was expected to be rejected.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame($property, $exception->getViolations()->get(0)->getPropertyPath());
        }
    }
}
