<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Output;

use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;

#[OA\Schema(required: ['chats', 'next'])]
final readonly class ChatListOutput
{
    /**
     * @param ChatItemOutput[] $chats
     */
    public function __construct(
        #[OA\Property(type: 'array', items: new OA\Items(ref: new Model(type: ChatItemOutput::class)))]
        public array $chats,
        #[OA\Property(description: 'The cursor to send as `before` for the following page, or null after the last one.')]
        public ?string $next,
    ) {
    }
}
