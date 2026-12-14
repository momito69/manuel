<?php

declare(strict_types=1);

namespace App\Chat\Application\Query;

use App\Chat\Domain\Model\ChatPage;
use App\Shared\Application\Query\QueryInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @implements QueryInterface<ChatPage>
 */
final readonly class ListChatsQuery implements QueryInterface
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Length(max: 255)]
        public string $owner,
        #[Assert\Range(min: 1, max: 100)]
        public int $limit,
        #[Assert\Uuid]
        public ?string $before = null,
        public ?bool $pinned = null,
    ) {
    }
}
