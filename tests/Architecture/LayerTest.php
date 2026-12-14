<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use PHPat\Selector\ClassNamespace;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class LayerTest
{
    public function testDomainDependsOnlyOnDomains(): Rule
    {
        return PHPat::rule()
            ->classes($this->layer('Domain'))
            ->canOnly()
            ->dependOn()
            ->classes($this->layer('Domain'))
            ->because('the domain stays free of any framework or library');
    }

    public function testApplicationDependsOnlyOnDomainsWiringAttributesAndConstraints(): Rule
    {
        return PHPat::rule()
            ->classes($this->layer('Application'))
            ->canOnly()
            ->dependOn()
            ->classes(
                $this->layer('Domain'),
                $this->layer('Application'),
                Selector::inNamespace('Symfony\Component\DependencyInjection\Attribute'),
                Selector::inNamespace('Symfony\Component\Validator\Constraints'),
            )
            ->because('only Symfony wiring attributes and the constraints of the commands are tolerated in the application layer');
    }

    public function testPresentationDoesNotDependOnInfrastructure(): Rule
    {
        return PHPat::rule()
            ->classes($this->layer('Presentation'))
            ->shouldNot()
            ->dependOn()
            ->classes($this->layer('Infrastructure'))
            ->because('the presentation receives ports, autowiring resolves the adapters');
    }

    public function testInfrastructureDoesNotDependOnPresentation(): Rule
    {
        return PHPat::rule()
            ->classes($this->layer('Infrastructure'))
            ->shouldNot()
            ->dependOn()
            ->classes($this->layer('Presentation'))
            ->because('the entry points call the adapters, never the other way around');
    }

    private function layer(string $layer): ClassNamespace
    {
        return Selector::inNamespace(\sprintf('/^App\\\\(?!Tests\\\\)[^\\\\]+\\\\%s(\\\\|$)/', $layer), true);
    }
}
