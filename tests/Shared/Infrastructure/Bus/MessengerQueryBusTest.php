<?php

declare(strict_types=1);

namespace App\Tests\Shared\Infrastructure\Bus;

use App\Shared\Application\Query\QueryInterface;
use App\Shared\Infrastructure\Bus\MessengerQueryBus;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\Exception\LogicException;

final class MessengerQueryBusTest extends TestCase
{
    public function testDispatchesTheQueryAsIs(): void
    {
        $spy = new SpyMessageBus();
        $query = new class implements QueryInterface {};

        new MessengerQueryBus($spy)->query($query);

        $this->assertCount(1, $spy->dispatched);
        $this->assertSame($query, $spy->dispatched[0]->getMessage());
        $this->assertSame([], $spy->dispatched[0]->all());
    }

    public function testReturnsTheHandledResult(): void
    {
        $result = new \stdClass();
        $spy = new SpyMessageBus(result: $result);

        $this->assertSame($result, new MessengerQueryBus($spy)->query(new class implements QueryInterface {}));
    }

    public function testRejectsAnUnhandledQuery(): void
    {
        $spy = new SpyMessageBus(handled: false);

        $this->expectException(LogicException::class);

        new MessengerQueryBus($spy)->query(new class implements QueryInterface {});
    }

    public function testRethrowsTheExceptionOfTheHandler(): void
    {
        $failure = new \RuntimeException('The handler failed.');
        $spy = new SpyMessageBus(failures: [$failure]);

        try {
            new MessengerQueryBus($spy)->query(new class implements QueryInterface {});
            self::fail('The exception of the handler was expected.');
        } catch (\RuntimeException $exception) {
            $this->assertSame($failure, $exception);
        }
    }

    public function testKeepsTheWrapperWhenSeveralHandlersFailed(): void
    {
        $spy = new SpyMessageBus(failures: ['first' => new \RuntimeException('First.'), 'second' => new \LogicException('Second.')]);

        $this->expectException(HandlerFailedException::class);

        new MessengerQueryBus($spy)->query(new class implements QueryInterface {});
    }
}
