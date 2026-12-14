<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Domain\Model;

use App\Documentation\Domain\Model\DocumentationChunk;
use PHPUnit\Framework\TestCase;

final class DocumentationChunkTest extends TestCase
{
    public function testHasAnAnchorWhenItsAddressPointsToASection(): void
    {
        $this->assertTrue($this->chunk('https://symfony.com/doc/8.2/routing.html#creating-routes')->hasAnchor());
    }

    public function testHasNoAnchorWhenItsAddressPointsToThePage(): void
    {
        $this->assertFalse($this->chunk('https://symfony.com/doc/8.2/routing.html')->hasAnchor());
    }

    private function chunk(string $url): DocumentationChunk
    {
        return new DocumentationChunk('8.2', 'routing.rst', 'Routing', 'Creating Routes', 'content', $url);
    }
}
