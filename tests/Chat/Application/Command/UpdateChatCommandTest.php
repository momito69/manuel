<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Command;

use App\Chat\Application\Command\UpdateChatCommand;
use App\Shared\Application\Port\CommandBusInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\ValidationFailedException;

final class UpdateChatCommandTest extends KernelTestCase
{
    private const string ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function invalidCommands(): iterable
    {
        yield 'blank chat id' => ['', 'Routing', 'id'];
        yield 'malformed chat id' => ['not-a-uuid', 'Routing', 'id'];
        yield 'blank title' => [self::ID, '', 'title'];
        yield 'title of spaces' => [self::ID, '   ', 'title'];
        yield 'title too long' => [self::ID, str_repeat('a', 256), 'title'];
    }

    #[DataProvider('invalidCommands')]
    public function testTheBusRejectsAnInvalidCommandWhateverItsSender(string $id, string $title, string $property): void
    {
        try {
            self::getContainer()->get(CommandBusInterface::class)->command(new UpdateChatCommand($id, $title, true));
            self::fail('The command was expected to be rejected.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame($property, $exception->getViolations()->get(0)->getPropertyPath());
        }
    }
}
