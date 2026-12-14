<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Application\Query;

use App\Documentation\Application\Query\ListDocumentationChunksQuery;
use App\Shared\Application\Port\QueryBusInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\ValidationFailedException;

final class ListDocumentationChunksQueryBusTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, ?string, string}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'version not major.minor' => ['latest', null, 'version'];
        yield 'capitalized component' => ['8.1', 'Messenger', 'component'];
        yield 'path as component' => ['8.1', '../security', 'component'];
        yield 'component followed by a newline' => ['8.1', "messenger\n", 'component'];
    }

    #[DataProvider('invalidQueries')]
    public function testTheBusRejectsAnInvalidQueryWhateverItsSender(string $version, ?string $component, string $property): void
    {
        try {
            self::getContainer()->get(QueryBusInterface::class)->query(new ListDocumentationChunksQuery('transports', $version, limit: 5, component: $component));
            self::fail('The query was expected to be rejected.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame($property, $exception->getViolations()->get(0)->getPropertyPath());
        }
    }
}
