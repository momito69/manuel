<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Application\Query;

use App\Documentation\Application\Query\EvaluateDocumentationSearchQuery;
use App\Documentation\Domain\Model\ReferenceQuestion;
use App\Tests\Documentation\AttributeValidator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EvaluateDocumentationSearchQueryTest extends TestCase
{
    // Arguments rather than queries: Infection only runs the tests that cover the constructor, and a data provider covers nothing
    /**
     * @return iterable<string, array{array{questions: ReferenceQuestion[], version: string, limit: int, maxDistance?: float}}>
     */
    public static function argumentsAtTheBounds(): iterable
    {
        yield 'lower bounds' => [['questions' => [new ReferenceQuestion('Routes?')], 'version' => '8.1', 'limit' => 5, 'maxDistance' => 0.0]];
        yield 'upper bounds' => [['questions' => [new ReferenceQuestion('Routes?')], 'version' => '8.1', 'limit' => 20, 'maxDistance' => 2.0]];
    }

    /**
     * @param array{questions: ReferenceQuestion[], version: string, limit: int, maxDistance?: float} $arguments
     */
    #[DataProvider('argumentsAtTheBounds')]
    public function testAcceptsTheBoundsOfEachArgument(array $arguments): void
    {
        $this->assertSame([], AttributeValidator::violatedProperties(new EvaluateDocumentationSearchQuery(...$arguments)));
    }

    /**
     * @return iterable<string, array{array{questions: ReferenceQuestion[], version: string, limit: int, maxDistance?: float}, string}>
     */
    public static function argumentsBeyondTheBounds(): iterable
    {
        yield 'no question' => [['questions' => [], 'version' => '8.1', 'limit' => 10], 'questions'];
        yield 'limit under the top' => [['questions' => [new ReferenceQuestion('Routes?')], 'version' => '8.1', 'limit' => 4], 'limit'];
        yield 'limit above 20' => [['questions' => [new ReferenceQuestion('Routes?')], 'version' => '8.1', 'limit' => 21], 'limit'];
        yield 'negative max distance' => [['questions' => [new ReferenceQuestion('Routes?')], 'version' => '8.1', 'limit' => 10, 'maxDistance' => -0.1], 'maxDistance'];
        yield 'max distance above 2' => [['questions' => [new ReferenceQuestion('Routes?')], 'version' => '8.1', 'limit' => 10, 'maxDistance' => 2.1], 'maxDistance'];
    }

    /**
     * @param array{questions: ReferenceQuestion[], version: string, limit: int, maxDistance?: float} $arguments
     */
    #[DataProvider('argumentsBeyondTheBounds')]
    public function testRejectsAnArgumentBeyondItsBounds(array $arguments, string $property): void
    {
        $this->assertSame([$property], AttributeValidator::violatedProperties(new EvaluateDocumentationSearchQuery(...$arguments)));
    }
}
