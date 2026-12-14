<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Command\CommandInterface;
use App\Shared\Application\Event\EventHandlerInterface;
use App\Shared\Application\Event\EventInterface;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Shared\Application\Query\QueryInterface;
use PHPat\Selector\ClassNamespace;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

final class MessageTest
{
    /**
     * @return iterable<string, Rule>
     */
    public function testMessagesAreReadonly(): iterable
    {
        foreach ([CommandInterface::class, QueryInterface::class, EventInterface::class] as $marker) {
            yield $marker => PHPat::rule()
                ->classes(Selector::AllOf(Selector::implements($marker), $this->sources()))
                ->should()
                ->beReadonly()
                ->because('a message is an immutable fact or request, whoever handles it');
        }
    }

    /**
     * @return iterable<string, Rule>
     */
    public function testMessagesImplementTheirMarker(): iterable
    {
        foreach (['Application\\\\Command' => CommandInterface::class, 'Application\\\\Query' => QueryInterface::class, 'Application\\\\Event' => EventInterface::class] as $folder => $marker) {
            yield $marker => PHPat::rule()
                ->classes($this->folder($folder))
                ->excluding(Selector::classname('/Handler$/', true))
                ->should()
                ->implement()
                ->classes(Selector::classname($marker))
                ->because('the marker routes the message to its bus');
        }
    }

    /**
     * @return iterable<string, Rule>
     */
    public function testHandlersImplementTheirInterface(): iterable
    {
        foreach (['Application\\\\Command' => CommandHandlerInterface::class, 'Application\\\\Query' => QueryHandlerInterface::class, 'Application\\\\EventHandler' => EventHandlerInterface::class] as $folder => $interface) {
            yield $interface => PHPat::rule()
                ->classes(Selector::AllOf($this->folder($folder), Selector::classname('/Handler$/', true)))
                ->should()
                ->implement()
                ->classes(Selector::classname($interface))
                ->because('the handler interface registers the handler on the right bus');
        }
    }

    public function testHandlersAreRegisteredByTheirInterface(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::appliesAttribute(AsMessageHandler::class))
            ->shouldNot()
            ->exist()
            ->because('the handler interface registers the handler on the right bus');
    }

    private function folder(string $folder): ClassNamespace
    {
        return Selector::inNamespace(\sprintf('/^App\\\\(?!Shared\\\\|Tests\\\\)[^\\\\]+\\\\%s$/', $folder), true);
    }

    private function sources(): ClassNamespace
    {
        return Selector::inNamespace('/^App\\\\(?!Tests(\\\\|$))/', true);
    }
}
