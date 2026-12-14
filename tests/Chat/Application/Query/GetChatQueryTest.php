<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Query;

use App\Chat\Application\Query\GetChatQuery;
use App\Shared\Application\Port\QueryBusInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\ValidationFailedException;

final class GetChatQueryTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIds(): iterable
    {
        yield 'blank id' => [''];
        yield 'malformed id' => ['not-a-uuid'];
    }

    #[DataProvider('invalidIds')]
    public function testTheBusRejectsAnInvalidQueryWhateverItsSender(string $id): void
    {
        try {
            self::getContainer()->get(QueryBusInterface::class)->query(new GetChatQuery($id));
            self::fail('The query was expected to be rejected.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame('id', $exception->getViolations()->get(0)->getPropertyPath());
        }
    }
}
