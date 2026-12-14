<?php

declare(strict_types=1);

namespace App\Tests\Chat\Application\Command;

use App\Chat\Application\Command\CreateMessageCommand;
use App\Chat\Domain\Model\Reply;
use App\Chat\Infrastructure\Assistant\AiAssistant;
use App\Shared\Application\Port\CommandBusInterface;
use App\Tests\Chat\Fake\FakeAssistant;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Messenger\Exception\ValidationFailedException;

final class CreateMessageCommandTest extends KernelTestCase
{
    /**
     * @return iterable<string, array{string, string, string, string, string}>
     */
    public static function invalidCommands(): iterable
    {
        $id = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';
        $messageId = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5c';

        yield 'blank chat id' => ['', $messageId, 'alice', 'Salut', 'chatId'];
        yield 'malformed chat id' => ['not-a-uuid', $messageId, 'alice', 'Salut', 'chatId'];
        yield 'blank message id' => [$id, '', 'alice', 'Salut', 'id'];
        yield 'malformed message id' => [$id, 'not-a-uuid', 'alice', 'Salut', 'id'];
        yield 'message id of another UUID version' => [$id, 'f47ac10b-58cc-4372-a567-0e02b2c3d479', 'alice', 'Salut', 'id'];
        yield 'blank owner' => [$id, $messageId, '', 'Salut', 'owner'];
        yield 'owner too long' => [$id, $messageId, str_repeat('a', 256), 'Salut', 'owner'];
        yield 'blank content' => [$id, $messageId, 'alice', '   ', 'content'];
        yield 'content too long' => [$id, $messageId, 'alice', str_repeat('a', 4001), 'content'];
    }

    #[DataProvider('invalidCommands')]
    public function testTheBusRejectsAnInvalidCommandWhateverItsSender(string $id, string $messageId, string $owner, string $content, string $property): void
    {
        $assistant = new FakeAssistant(new Reply('Ignoré'));
        self::getContainer()->set(AiAssistant::class, $assistant);

        try {
            self::getContainer()->get(CommandBusInterface::class)->command(new CreateMessageCommand($id, $messageId, $owner, $content));
            self::fail('The command was expected to be rejected.');
        } catch (ValidationFailedException $exception) {
            $this->assertSame($property, $exception->getViolations()->get(0)->getPropertyPath());
            $this->assertNull($assistant->lastMessage);
        }
    }
}
