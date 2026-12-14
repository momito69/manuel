<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Command;

use App\Chat\Application\Command\DeleteChatCommand;
use App\Shared\Application\Port\CommandBusInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\ValidationFailedException;

final class DeleteChatCommandTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidCommands(): iterable
    {
        yield 'blank chat id' => ['', 'id'];
        yield 'malformed chat id' => ['not-a-uuid', 'id'];
    }

    #[DataProvider('invalidCommands')]
    public function testTheBusRejectsAnInvalidCommandWhateverItsSender(string $id, string $property): void
    {
        try {
            self::getContainer()->get(CommandBusInterface::class)->command(new DeleteChatCommand($id));
            self::fail('The command was expected to be rejected.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame($property, $exception->getViolations()->get(0)->getPropertyPath());
        }
    }
}
