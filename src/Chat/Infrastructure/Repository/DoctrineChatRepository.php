<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Repository;

use App\Chat\Domain\Model\Chat;
use App\Chat\Domain\Port\ChatRepositoryInterface;
use App\Chat\Infrastructure\Entity\Chat as ChatEntity;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Symfony\Component\ObjectMapper\ObjectMapperInterface;
use Symfony\Component\Uid\Uuid;

final readonly class DoctrineChatRepository implements ChatRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private ObjectMapperInterface $objectMapper,
    ) {
    }

    public function create(string $id, string $owner, string $title): void
    {
        $this->entityManager->persist(new ChatEntity(Uuid::fromString($id), $owner, $title));
    }

    public function exists(string $id, string $owner): bool
    {
        return null !== $this->entityManager->getRepository(ChatEntity::class)->findOneBy(['id' => Uuid::fromString($id), 'owner' => $owner]);
    }

    public function find(string $id): ?Chat
    {
        $chat = $this->entityManager->find(ChatEntity::class, Uuid::fromString($id));

        return null === $chat ? null : $this->objectMapper->map($chat, Chat::class);
    }

    public function findBy(string $owner, int $limit, ?string $before = null, ?bool $pinned = null): array
    {
        $queryBuilder = $this->entityManager->getRepository(ChatEntity::class)->createQueryBuilder('chat')
            ->where('chat.owner = :owner')
            ->setParameter('owner', $owner)
            ->setMaxResults($limit);
        if (null !== $before) {
            $queryBuilder->setParameter('before', Uuid::fromString($before), UuidType::NAME);
        }

        if (true === $pinned) {
            $queryBuilder
                ->andWhere('chat.pinnedAt IS NOT NULL')
                ->orderBy('chat.pinnedAt', \SortDirection::Descending);
            if (null !== $before) {
                // Unpinned since, the cursor has no place left among the pinned chats: the paging ends.
                $queryBuilder
                    ->andWhere('chat.pinnedAt < :pinnedAt OR (chat.pinnedAt = :pinnedAt AND chat.id < :before)')
                    ->setParameter('pinnedAt', $this->entityManager->getRepository(ChatEntity::class)->findOneBy(['id' => Uuid::fromString($before), 'owner' => $owner])?->pinnedAt, Types::DATETIMETZ_IMMUTABLE);
            }
        } else {
            if (false === $pinned) {
                $queryBuilder->andWhere('chat.pinnedAt IS NULL');
            }
            if (null !== $before) {
                $queryBuilder->andWhere('chat.id < :before');
            }
        }
        // A UUID v7 starts with the time its client put in it, so the list follows that clock, not createdAt (ADR-0003).
        $queryBuilder->addOrderBy('chat.id', \SortDirection::Descending);

        /** @var ChatEntity[] $chats */
        $chats = $queryBuilder->getQuery()->getResult();

        return array_map(fn (ChatEntity $chat): Chat => $this->objectMapper->map($chat, Chat::class), $chats);
    }

    public function update(Chat $chat): void
    {
        $entity = $this->entityManager->find(ChatEntity::class, Uuid::fromString($chat->id));
        if (null !== $entity) {
            $this->objectMapper->map($chat, $entity);
        }
    }

    public function delete(string $id): void
    {
        $chat = $this->entityManager->find(ChatEntity::class, Uuid::fromString($id));
        if (null !== $chat) {
            $this->entityManager->remove($chat);
        }
    }
}
