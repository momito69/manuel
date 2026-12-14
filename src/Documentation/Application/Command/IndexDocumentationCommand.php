<?php

declare(strict_types=1);

namespace App\Documentation\Application\Command;

use App\Shared\Application\Command\CommandInterface;

/**
 * @implements CommandInterface<int>
 */
final readonly class IndexDocumentationCommand implements CommandInterface
{
    public function __construct(
        public string $version,
    ) {
    }
}
