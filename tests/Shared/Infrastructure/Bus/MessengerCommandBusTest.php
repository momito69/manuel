<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Bus;

use App\Shared\Application\Command\CommandInterface;
use App\Shared\Infrastructure\Bus\MessengerCommandBus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Exception\LogicException;

final class MessengerCommandBusTest extends TestCase
{
    public function testDispatchesTheCommandAsIs(): void
    {
        $spy = new SpyMessageBus();
        $command = new class implements CommandInterface {};

        new MessengerCommandBus($spy)->command($command);

        $this->assertCount(1, $spy->dispatched);
        $this->assertSame($command, $spy->dispatched[0]->getMessage());
        $this->assertSame([], $spy->dispatched[0]->all());
    }

    public function testReturnsTheHandledResult(): void
    {
        $result = new \stdClass();
        $spy = new SpyMessageBus(result: $result);

        $this->assertSame($result, new MessengerCommandBus($spy)->command(new class implements CommandInterface {}));
    }

    public function testRejectsAnUnhandledCommand(): void
    {
        $spy = new SpyMessageBus(handled: false);

        $this->expectException(LogicException::class);

        new MessengerCommandBus($spy)->command(new class implements CommandInterface {});
    }

    public function testRethrowsTheExceptionOfTheHandler(): void
    {
        $failure = new \RuntimeException('The handler failed.');
        $spy = new SpyMessageBus(failures: [$failure]);

        try {
            new MessengerCommandBus($spy)->command(new class implements CommandInterface {});
            self::fail('The exception of the handler was expected.');
        } catch (\RuntimeException $exception) {
            $this->assertSame($failure, $exception);
        }
    }

    public function testKeepsTheWrapperWhenSeveralHandlersFailed(): void
    {
        $spy = new SpyMessageBus(failures: ['first' => new \RuntimeException('First.'), 'second' => new \LogicException('Second.')]);

        $this->expectException(HandlerFailedException::class);

        new MessengerCommandBus($spy)->command(new class implements CommandInterface {});
    }
}
