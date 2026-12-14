<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\Tool;

use App\Chat\Infrastructure\Tool\DocumentationSearchLimiter;
use App\Chat\Infrastructure\Tool\DocumentationSearchTool;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\Toolbox\Event\ToolCallRequested;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Tool\ExecutionReference;
use Symfony\AI\Platform\Tool\Tool;

final class DocumentationSearchLimiterTest extends TestCase
{
    public function testLetsTheSearchesUnderTheLimitThrough(): void
    {
        $limiter = new DocumentationSearchLimiter(2);

        $this->assertFalse($this->search($limiter)->isDenied());
        $this->assertFalse($this->search($limiter)->isDenied());
    }

    public function testDeniesTheSearchBeyondTheLimit(): void
    {
        $limiter = new DocumentationSearchLimiter(2);
        $this->search($limiter);
        $this->search($limiter);

        $event = $this->search($limiter);

        $this->assertTrue($event->isDenied());
        $this->assertSame('Search limit reached: answer from the chunks you already have, or say that the documentation does not cover the question.', $event->getDenialReason());
    }

    public function testCountsAgainAfterAReset(): void
    {
        $limiter = new DocumentationSearchLimiter(1);
        $this->search($limiter);

        $limiter->reset();

        $this->assertFalse($this->search($limiter)->isDenied());
    }

    public function testLetsTheOtherToolsThrough(): void
    {
        $limiter = new DocumentationSearchLimiter(0);

        $this->assertFalse($this->call($limiter, 'get_weather')->isDenied());
    }

    private function search(DocumentationSearchLimiter $limiter): ToolCallRequested
    {
        return $this->call($limiter, DocumentationSearchTool::NAME);
    }

    private function call(DocumentationSearchLimiter $limiter, string $tool): ToolCallRequested
    {
        $event = new ToolCallRequested(
            new ToolCall('call_1', $tool, ['query' => 'declare a route']),
            new Tool(new ExecutionReference(DocumentationSearchTool::class), $tool, 'A tool'),
        );
        $limiter($event);

        return $event;
    }
}
