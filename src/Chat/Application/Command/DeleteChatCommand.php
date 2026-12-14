<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

use App\Shared\Application\Command\CommandInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements CommandInterface<null>
 */
final readonly class DeleteChatCommand implements CommandInterface
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $id,
    ) {
    }
}
