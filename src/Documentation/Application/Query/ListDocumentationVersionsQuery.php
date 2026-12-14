<?php

declare(strict_types=1);

namespace App\Documentation\Application\Query;

use App\Documentation\Domain\Model\IndexedVersions;
use App\Shared\Application\Query\QueryInterface;

/**
 * @implements QueryInterface<IndexedVersions>
 */
final readonly class ListDocumentationVersionsQuery implements QueryInterface
{
}
