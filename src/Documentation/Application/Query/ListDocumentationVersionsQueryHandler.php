<?php

declare(strict_types=1);

namespace App\Documentation\Application\Query;

use App\Documentation\Domain\Model\IndexedVersions;
use App\Documentation\Domain\Port\DocumentationSearcherInterface;
use App\Shared\Application\Query\QueryHandlerInterface;

final readonly class ListDocumentationVersionsQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private DocumentationSearcherInterface $searcher,
    ) {
    }

    public function __invoke(ListDocumentationVersionsQuery $query): IndexedVersions
    {
        return $this->searcher->versions();
    }
}
