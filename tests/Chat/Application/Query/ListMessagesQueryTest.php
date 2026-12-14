<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Query;

use App\Chat\Application\Query\ListMessagesQuery;
use App\Shared\Application\Port\QueryBusInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\ValidationFailedException;

final class ListMessagesQueryTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function invalidQueries(): iterable
    {
        $id = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';

        yield 'blank chat id' => ['', 'alice', 'id'];
        yield 'malformed chat id' => ['not-a-uuid', 'alice', 'id'];
        yield 'blank owner' => [$id, '', 'owner'];
        yield 'owner too long' => [$id, str_repeat('a', 256), 'owner'];
    }

    #[DataProvider('invalidQueries')]
    public function testTheBusRejectsAnInvalidQueryWhateverItsSender(string $id, string $owner, string $property): void
    {
        try {
            self::getContainer()->get(QueryBusInterface::class)->query(new ListMessagesQuery($id, $owner));
            self::fail('The query was expected to be rejected.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame($property, $exception->getViolations()->get(0)->getPropertyPath());
        }
    }
}
