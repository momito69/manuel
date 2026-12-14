<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Entity;

use App\Chat\Domain\Model\Chat as ChatModel;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\ObjectMapper\Attribute\Map;
use Symfony\Component\Uid\Uuid;

#[ORM\Entity]
#[ORM\Index(name: 'chat_owner_id_idx', columns: ['owner', 'id'])]
#[ORM\Index(name: 'chat_owner_pinned_at_idx', columns: ['owner', 'pinned_at', 'id'], options: ['where' => '(pinned_at IS NOT NULL)'])]
#[Map(target: ChatModel::class)]
class Chat
{
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, updatable: false)]
    public \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    public \DateTimeImmutable $updatedAt;

    public function __construct(
        #[ORM\Id]
        #[ORM\Column(type: UuidType::NAME)]
        // Also read when the domain Chat is mapped onto this entity, whose readonly id is then left as is
        #[Map(transform: 'strval')]
        public readonly Uuid $id,
        #[ORM\Column]
        public readonly string $owner,
        #[ORM\Column(length: 255)]
        public string $title,
        #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
        public ?\DateTimeImmutable $pinnedAt = null,
    ) {
    }
}
