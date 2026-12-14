<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Domain\Model;

use App\Documentation\Domain\Model\IndexedVersions;
use PHPUnit\Framework\TestCase;

final class IndexedVersionsTest extends TestCase
{
    public function testListsTheVersionsHighestFirstComparedNumberByNumber(): void
    {
        $versions = new IndexedVersions(['8.2', '8.10', '7.4', '8.9']);

        $this->assertSame(['8.10', '8.9', '8.2', '7.4'], $versions->all());
        $this->assertSame('8.10', $versions->latest());
    }

    public function testTellsWhetherAVersionIsIndexed(): void
    {
        $versions = new IndexedVersions(['8.2', '8.1']);

        $this->assertTrue($versions->contains('8.1'));
        $this->assertFalse($versions->contains('7.4'));
        $this->assertFalse($versions->contains('8'));
    }

    public function testHasNoLatestVersionWhenNothingIsIndexed(): void
    {
        $versions = new IndexedVersions([]);

        $this->assertTrue($versions->isEmpty());
        $this->assertNull($versions->latest());
        $this->assertSame([], $versions->all());
    }
}
