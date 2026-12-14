<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Output;

use App\Chat\Domain\Model\Reply;
use App\Chat\Domain\Model\Source;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(source: Reply::class)]
final readonly class ReplyOutput
{
    /**
     * @param Source[] $sources
     */
    public function __construct(
        public ?string $content,
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: Source::class)))]
        public array $sources,
    ) {
    }
}
