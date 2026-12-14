<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Output;

use App\Chat\Domain\Model\Chat;
use OpenApi\Attributes as OA;
use Symfony\Component\ObjectMapper\Attribute\Map;

#[Map(source: Chat::class)]
#[OA\Schema(required: ['id', 'title', 'createdAt', 'updatedAt', 'pinnedAt'])]
final readonly class ChatItemOutput
{
    public function __construct(
        public string $id,
        public string $title,
        public \DateTimeImmutable $createdAt,
        #[OA\Property(description: 'When the chat was last renamed, pinned or unpinned; its creation date until then.')]
        public \DateTimeImmutable $updatedAt,
        #[OA\Property(description: 'When the user pinned the chat, or null when it is not pinned.')]
        public ?\DateTimeImmutable $pinnedAt,
    ) {
    }
}
