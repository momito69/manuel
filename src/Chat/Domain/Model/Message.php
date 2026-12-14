<?php

declare(strict_types=1);

namespace App\Chat\Domain\Model;

use App\Chat\Domain\Enum\Role;

final readonly class Message
{
    /**
     * @param Source[] $sources
     */
    public function __construct(
        public string $id,
        public Role $role,
        public string $content,
        public array $sources,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
