<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Domain\Enum;

use App\Documentation\Domain\Enum\SearchScope;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class SearchScopeTest extends TestCase
{
    #[TestWith(['precise', 5])]
    #[TestWith(['broad', 15])]
    public function testLimitsTheNumberOfChunks(string $scope, int $limit): void
    {
        $this->assertSame($limit, SearchScope::from($scope)->limit());
    }
}
