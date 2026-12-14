<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Command;

use App\Chat\Application\Command\CreateChatCommand;
use App\Shared\Application\Port\CommandBusInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\ValidationFailedException;

final class CreateChatCommandTest extends KernelTestCase
{
    private const string ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';

    /**
     * @return iterable<string, array{string, string, string, string}>
     */
    public static function invalidCommands(): iterable
    {
        yield 'blank id' => ['', 'alice', 'New chat', 'id'];
        yield 'malformed id' => ['not-a-uuid', 'alice', 'New chat', 'id'];
        yield 'id of another UUID version' => ['f47ac10b-58cc-4372-a567-0e02b2c3d479', 'alice', 'New chat', 'id'];
        yield 'blank owner' => [self::ID, '', 'New chat', 'owner'];
        yield 'owner too long' => [self::ID, str_repeat('a', 256), 'New chat', 'owner'];
        yield 'blank title' => [self::ID, 'alice', '', 'title'];
        yield 'title of spaces' => [self::ID, 'alice', '   ', 'title'];
        yield 'title too long' => [self::ID, 'alice', str_repeat('a', 256), 'title'];
    }

    #[DataProvider('invalidCommands')]
    public function testTheBusRejectsAnInvalidCommandWhateverItsSender(string $id, string $owner, string $title, string $property): void
    {
        try {
            self::getContainer()->get(CommandBusInterface::class)->command(new CreateChatCommand($id, $owner, $title));
            self::fail('The command was expected to be rejected.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame($property, $exception->getViolations()->get(0)->getPropertyPath());
        }
    }
}
