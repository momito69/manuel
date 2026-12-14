<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ListChatsInput
{
    public function __construct(
        #[Assert\Range(min: 1, max: 100)]
        public int $limit = 20,
        #[Assert\Uuid]
        #[OA\Property(description: 'The `next` cursor of the previous page, sent back as is; omitted for the first page.')]
        public ?string $before = null,
        // A string, not a bool: the query string turns an unknown value into null, silently.
        #[Assert\Choice(choices: ['true', 'false'])]
        #[OA\Property(description: 'true for the pinned chats only, most recently pinned first; false for the others; omitted for all of them.', enum: ['true', 'false'])]
        public ?string $pinned = null,
    ) {
    }

    public function pinned(): ?bool
    {
        return null === $this->pinned ? null : 'true' === $this->pinned;
    }
}
