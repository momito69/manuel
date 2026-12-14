<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Input;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class ChatInput
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        #[OA\Property(description: 'The title of the chat, kept as it is sent.')]
        public string $title,
        #[OA\Property(description: 'true to pin the chat now, or to keep it pinned since its first pin; false to unpin it.')]
        public bool $pinned,
    ) {
    }
}
