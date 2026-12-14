<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\EventListener;

use App\Chat\Domain\Port\ClockInterface;
use App\Chat\Infrastructure\Entity\Chat;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Events;

#[AsDoctrineListener(event: Events::prePersist)]
#[AsDoctrineListener(event: Events::onFlush)]
final readonly class ChatListener
{
    public function __construct(
        private ClockInterface $clock,
    ) {
    }

    public function prePersist(PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($entity instanceof Chat) {
            $entity->createdAt = $entity->updatedAt = $this->clock->now();
        }
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();

        foreach ($unitOfWork->getScheduledEntityUpdates() as $entity) {
            if ($entity instanceof Chat) {
                $entity->updatedAt = $this->clock->now();
                $unitOfWork->recomputeSingleEntityChangeSet($entityManager->getClassMetadata(Chat::class), $entity);
            }
        }
    }
}
