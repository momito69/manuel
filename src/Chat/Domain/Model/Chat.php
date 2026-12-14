<?php

declare(strict_types=1);

namespace App\Chat\Domain\Model;

final class Chat
{
    public function __construct(
        public readonly string $id,
        public string $title,
        public readonly \DateTimeImmutable $createdAt,
        public readonly \DateTimeImmutable $updatedAt,
        public ?\DateTimeImmutable $pinnedAt = null,
    ) {
    }
}
