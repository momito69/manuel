<?php

declare(strict_types=1);

namespace App\Chat\Domain\Model;

final readonly class ChatPage
{
    /**
     * @param Chat[] $chats
     */
    public function __construct(
        public array $chats,
        public ?string $next,
    ) {
    }
}
