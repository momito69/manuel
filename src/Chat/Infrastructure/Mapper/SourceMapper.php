<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Mapper;

use App\Chat\Domain\Model\Source;
use Symfony\AI\Agent\Toolbox\Source\SourceCollection;

final class SourceMapper
{
    /**
     * @return Source[]
     */
    public static function map(mixed $collection): array
    {
        // No source at all is normal: the model may answer without calling the tool.
        if (null === $collection) {
            return [];
        }
        if (!$collection instanceof SourceCollection) {
            throw new \UnexpectedValueException(\sprintf('The agent sources must be a %s, %s given.', SourceCollection::class, get_debug_type($collection)));
        }

        $sources = [];
        foreach ($collection->all() as $source) {
            $ref = $source->getReference();
            $sources[$ref] ??= new Source($source->getName(), $ref);
        }

        return array_values($sources);
    }
}
