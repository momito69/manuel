<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Application\Query;

use App\Documentation\Application\Query\ListDocumentationVersionsQuery;
use App\Documentation\Application\Query\ListDocumentationVersionsQueryHandler;
use App\Tests\Documentation\Fake\FakeDocumentationSearcher;
use PHPUnit\Framework\TestCase;

final class ListDocumentationVersionsQueryHandlerTest extends TestCase
{
    public function testReturnsTheIndexedVersions(): void
    {
        $this->assertSame(['8.2', '8.1'], new ListDocumentationVersionsQueryHandler(new FakeDocumentationSearcher([], ['8.2', '8.1']))(new ListDocumentationVersionsQuery())->all());
    }

    public function testReturnsNothingWhenNothingIsIndexed(): void
    {
        $this->assertSame([], new ListDocumentationVersionsQueryHandler(new FakeDocumentationSearcher([], []))(new ListDocumentationVersionsQuery())->all());
    }
}
