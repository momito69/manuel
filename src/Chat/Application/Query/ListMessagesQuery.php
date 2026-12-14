<?php

declare(strict_types=1);

namespace App\Chat\Application\Query;

use App\Chat\Domain\Model\Message;
use App\Shared\Application\Query\QueryInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements QueryInterface<Message[]>
 */
final readonly class ListMessagesQuery implements QueryInterface
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Uuid]
        public string $id,
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $owner,
    ) {
    }
}
