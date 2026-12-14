<?php

declare(strict_types=1);

namespace App\Tests\Architecture;

use Doctrine\ORM\Mapping\Entity;
use PHPat\Selector\Selector;
use PHPat\Test\Builder\Rule;
use PHPat\Test\PHPat;

final class EntityTest
{
    public function testEntitiesLiveInInfrastructureEntity(): Rule
    {
        return PHPat::rule()
            ->classes(Selector::AllOf(
                Selector::appliesAttribute(Entity::class),
                Selector::Not(Selector::inNamespace('/^App\\\\[^\\\\]+\\\\Infrastructure\\\\Entity$/', true)),
            ))
            ->shouldNot()
            ->exist()
            ->because('Doctrine entities live in <Module>/Infrastructure/Entity/');
    }
}
