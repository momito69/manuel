<?php

declare(strict_types=1);

namespace App\Tests\Chat\Fake;

use Symfony\AI\Agent\AgentInterface;
use Symfony\AI\Agent\Execution\Execution;
use Symfony\AI\Agent\Execution\ExecutionInterface;
use Symfony\AI\Agent\Execution\Update\Result;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\UserMessage;
use Symfony\AI\Platform\Result\ObjectResult;
use Symfony\AI\Platform\Result\TextResult;

final class FakeAgent implements AgentInterface
{
    public string|MessageBag|UserMessage|null $lastInput = null;

    public function __construct(
        private readonly string|object $reply,
        private readonly mixed $sources = null,
        private readonly ?\Throwable $failure = null,
    ) {
    }

    public function call(string|MessageBag|UserMessage $input, array $options = []): ExecutionInterface
    {
        $this->lastInput = $input;

        return new Execution(function (): \Generator {
            if ($this->failure instanceof \Throwable) {
                throw $this->failure;
            }

            $result = \is_string($this->reply) ? new TextResult($this->reply) : new ObjectResult($this->reply);
            if (null !== $this->sources) {
                $result->getMetadata()->add('sources', $this->sources);
            }

            yield new Result($result);
        });
    }

    public function getName(): string
    {
        return 'fake';
    }
}
