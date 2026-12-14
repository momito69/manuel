<?php

declare(strict_types=1);

namespace App\Chat\Application\Query;

use App\Chat\Domain\Model\Chat;
use App\Shared\Application\Query\QueryInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements QueryInterface<Chat>
 */
final readonly class GetChatQuery implements QueryInterface
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $id,
    ) {
    }
}
