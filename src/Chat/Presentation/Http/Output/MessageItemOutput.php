<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Output;

use App\Chat\Domain\Enum\Role;
use App\Chat\Domain\Model\Message;
use App\Chat\Domain\Model\Source;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(source: Message::class)]
final readonly class MessageItemOutput
{
    /**
     * @param Source[] $sources
     */
    public function __construct(
        public string $id,
        public Role $role,
        public string $content,
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: Source::class)))]
        public array $sources,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
