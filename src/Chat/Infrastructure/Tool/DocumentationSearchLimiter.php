<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Tool;

use Symfony\AI\Agent\Toolbox\Event\ToolCallRequested;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Contracts\Service\ResetInterface;

#[AsEventListener]
final class DocumentationSearchLimiter implements ResetInterface
{
    private int $searches = 0;

    public function __construct(
        private readonly int $limit = 2,
    ) {
    }

    public function __invoke(ToolCallRequested $event): void
    {
        if (DocumentationSearchTool::NAME !== $event->getToolCall()->getName()) {
            return;
        }

        if (++$this->searches > $this->limit) {
            $event->deny('Search limit reached: answer from the chunks you already have, or say that the documentation does not cover the question.');
        }
    }

    public function reset(): void
    {
        $this->searches = 0;
    }
}
