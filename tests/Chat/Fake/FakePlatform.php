<?php

declare(strict_types=1);

namespace App\Tests\Chat\Fake;

use Symfony\AI\Platform\Model;
use Symfony\AI\Platform\ModelCatalog\ModelCatalogInterface;
use Symfony\AI\Platform\PlatformInterface;
use Symfony\AI\Platform\Result\DeferredResult;
use Symfony\AI\Platform\Result\ResultInterface;
use Symfony\AI\Platform\Test\MockPlatformFactory;

final class FakePlatform implements PlatformInterface
{
    /** @var ResultInterface[] */
    public array $results = [];

    /** @var array<array<string|int, mixed>|string|object> */
    public array $inputs = [];

    private readonly PlatformInterface $platform;

    public function __construct()
    {
        $this->platform = MockPlatformFactory::createPlatform(function (Model $model, array|string|object $input): ResultInterface {
            $this->inputs[] = $input;

            return array_shift($this->results) ?? throw new \LogicException('No result left to return.');
        });
    }

    public function invoke(string|Model $model, array|string|object $input, array $options = []): DeferredResult
    {
        return $this->platform->invoke($model, $input, $options);
    }

    public function getModelCatalog(): ModelCatalogInterface
    {
        return $this->platform->getModelCatalog();
    }
}
