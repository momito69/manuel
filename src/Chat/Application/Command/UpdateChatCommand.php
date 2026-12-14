<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

use App\Shared\Application\Command\CommandInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements CommandInterface<null>
 */
final readonly class UpdateChatCommand implements CommandInterface
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $id,
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public string $title,
        public bool $pinned,
    ) {
    }
}
