<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class PortTest
{
    private const array BUSES = ['Command', 'Query', 'Event'];

    public function testDomainInterfacesAreBusinessPorts(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::AllOf(
                Selector::isInterface(),
                Selector::inNamespace('/^App\\\\(?!Shared\\\\|Tests\\\\)[^\\\\]+\\\\Domain(\\\\|$)/', true),
                Selector::Not(Selector::inNamespace('/^App\\\\[^\\\\]+\\\\Domain\\\\Port(\\\\|$)/', true)),
            ))
            ->shouldNot()
            ->exist()
            ->because('the business ports of a module live in Domain/Port/');
    }

    /**
     * @return iterable<string, Rule>
     */
    public function testBusesImplementTheirPort(): iterable
    {
        foreach (self::BUSES as $bus) {
            yield $bus => PHPat::rule()
                ->classes(Selector::classname(\sprintf('App\Shared\Infrastructure\Bus\Messenger%sBus', $bus)))
                ->should()
                ->implement()
                ->classes(Selector::classname(\sprintf('App\Shared\Application\Port\%sBusInterface', $bus)))
                ->because('a bus is reached through its port in Shared/Application/Port/');
        }
    }

    public function testBusFolderHoldsOnlyTheBuses(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::AllOf(
                Selector::inNamespace('App\Shared\Infrastructure\Bus'),
                Selector::Not(Selector::classname(\sprintf('/\\\\Messenger(%s)Bus$/', implode('|', self::BUSES)), true)),
            ))
            ->shouldNot()
            ->exist()
            ->because('a renamed or new bus must stay covered by testBusesImplementTheirPort');
    }
}
