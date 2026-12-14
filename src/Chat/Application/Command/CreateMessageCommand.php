<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

use App\Chat\Domain\Model\Reply;
use App\Shared\Application\Command\CommandInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements CommandInterface<Reply>
 */
final readonly class CreateMessageCommand implements CommandInterface
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $chatId,
        #[Assert\NotBlank]
        #[Assert\Uuid(versions: [Assert\Uuid::V7_MONOTONIC])]
        public string $id,
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $owner,
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 4000)]
        public string $content,
    ) {
    }
}
