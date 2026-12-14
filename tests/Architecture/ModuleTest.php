<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class ModuleTest
{
    /**
     * @return iterable<string, Rule>
     */
    public function testModulesReachEachOtherOnlyThroughTheirDomain(): iterable
    {
        foreach ($this->modules() as $module) {
            yield $module => PHPat::rule()
                ->classes(Selector::inNamespace('App\\'.$module))
                ->shouldNot()
                ->dependOn()
                ->classes(Selector::inNamespace(\sprintf('/^App\\\\(?!%s\\\\|Shared\\\\|Tests\\\\)[^\\\\]+\\\\(Application|Infrastructure|Presentation)(\\\\|$)/', $module), true))
                ->excluding(Selector::inNamespace('/^App\\\\[^\\\\]+\\\\Application\\\\Event$/', true))
                ->because('a module imports from another module only through its Domain and its events');
        }
    }

    /**
     * @return iterable<string, Rule>
     */
    public function testModulesUseSharedOnlyThroughItsDomainAndApplication(): iterable
    {
        foreach ($this->modules() as $module) {
            yield $module => PHPat::rule()
                ->classes(Selector::inNamespace('App\\'.$module))
                ->shouldNot()
                ->dependOn()
                ->classes(Selector::inNamespace('/^App\\\\Shared\\\\(Infrastructure|Presentation)(\\\\|$)/', true))
                ->because('a module reaches the buses through their ports in Shared/Application/Port/');
        }
    }

    public function testSharedDoesNotDependOnAnyModule(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace('App\Shared'))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::inNamespace('/^App\\\\(?!Shared(\\\\|$)|Tests(\\\\|$))/', true))
            ->because('nothing enters Shared until two modules need it, and it never knows them');
    }

    /**
     * @return string[]
     */
    private function modules(): array
    {
        $modules = array_map(basename(...), glob(\dirname(__DIR__, 2).'/src/*', \GLOB_ONLYDIR) ?: []);

        return array_values(array_diff($modules, ['Shared']));
    }
}
