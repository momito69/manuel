<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Application\Query;

use App\Documentation\Application\Query\ListDocumentationChunksQuery;
use App\Tests\Documentation\AttributeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ListDocumentationChunksQueryTest extends TestCase
{
    // Arguments rather than queries: Infection only runs the tests that cover the constructor, and a data provider covers nothing
    /**
     * @return iterable<string, array{array{question: string, version: string, limit: int, maxDistance?: float, margin?: float}}>
     */
    public static function argumentsAtTheBounds(): iterable
    {
        yield 'lower bounds' => [['question' => str_repeat('a', 1000), 'version' => '8.1', 'limit' => 1, 'maxDistance' => 0.0, 'margin' => 0.0]];
        yield 'upper bounds' => [['question' => 'transports', 'version' => '8.1', 'limit' => 20, 'maxDistance' => 2.0, 'margin' => 2.0]];
    }

    /**
     * @param array{question: string, version: string, limit: int, maxDistance?: float, margin?: float} $arguments
     */
    #[DataProvider('argumentsAtTheBounds')]
    public function testAcceptsTheBoundsOfEachArgument(array $arguments): void
    {
        $this->assertSame([], AttributeValidator::violatedProperties(new ListDocumentationChunksQuery(...$arguments)));
    }

    /**
     * @return iterable<string, array{array{question: string, version: string, limit: int, maxDistance?: float, margin?: float}, string}>
     */
    public static function argumentsBeyondTheBounds(): iterable
    {
        yield 'question too long' => [['question' => str_repeat('a', 1001), 'version' => '8.1', 'limit' => 5], 'question'];
        yield 'no chunk' => [['question' => 'transports', 'version' => '8.1', 'limit' => 0], 'limit'];
        yield 'too many chunks' => [['question' => 'transports', 'version' => '8.1', 'limit' => 21], 'limit'];
        yield 'negative max distance' => [['question' => 'transports', 'version' => '8.1', 'limit' => 5, 'maxDistance' => -0.1], 'maxDistance'];
        yield 'max distance above 2' => [['question' => 'transports', 'version' => '8.1', 'limit' => 5, 'maxDistance' => 2.1], 'maxDistance'];
        yield 'negative margin' => [['question' => 'transports', 'version' => '8.1', 'limit' => 5, 'margin' => -0.1], 'margin'];
        yield 'margin above 2' => [['question' => 'transports', 'version' => '8.1', 'limit' => 5, 'margin' => 2.1], 'margin'];
    }

    /**
     * @param array{question: string, version: string, limit: int, maxDistance?: float, margin?: float} $arguments
     */
    #[DataProvider('argumentsBeyondTheBounds')]
    public function testRejectsAnArgumentBeyondItsBounds(array $arguments, string $property): void
    {
        $this->assertSame([$property], AttributeValidator::violatedProperties(new ListDocumentationChunksQuery(...$arguments)));
    }
}
