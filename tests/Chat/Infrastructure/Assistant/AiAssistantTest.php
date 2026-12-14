<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\Assistant;

use App\Chat\Domain\Exception\AssistantUnavailableException;
use App\Chat\Domain\Exception\ChatConflictException;
use App\Chat\Domain\Model\Reply;
use App\Chat\Domain\Model\Source;
use App\Chat\Infrastructure\Assistant\AiAssistant;
use App\Tests\Chat\Fake\FakeAgent;
use App\Tests\Chat\Fake\FakeClock;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Agent\Exception\ConflictException;
use Symfony\AI\Agent\Exception\MaxIterationsExceededException;
use Symfony\AI\Agent\Toolbox\Source\Source as ToolSource;
use Symfony\AI\Agent\Toolbox\Source\SourceCollection;
use Symfony\AI\Platform\Exception\RateLimitExceededException;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\UserMessage;

final class AiAssistantTest extends TestCase
{
    private const string CHAT_ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';
    private const string MESSAGE_ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5c';

    public function testContinuesTheChatWithTheUserMessage(): void
    {
        $agent = new FakeAgent('Bonjour !');
        $assistant = $this->assistant($agent);

        $this->assertEquals(new Reply('Bonjour !'), $assistant->reply(self::CHAT_ID, self::MESSAGE_ID, 'Salut'));
        $this->assertInstanceOf(MessageBag::class, $agent->lastInput);
        $this->assertSame(self::CHAT_ID, $agent->lastInput->getId()->toRfc4122());
        $this->assertCount(1, $agent->lastInput);
        $this->assertInstanceOf(UserMessage::class, $message = $agent->lastInput->getMessages()[0]);
        $this->assertSame('Salut', $message->asText());
    }

    public function testAsksUnderTheIdOfTheClientAndDatesTheQuestionByTheServer(): void
    {
        $agent = new FakeAgent('Bonjour !');

        $this->assistant($agent)->reply(self::CHAT_ID, self::MESSAGE_ID, 'Salut');

        $this->assertInstanceOf(MessageBag::class, $agent->lastInput);
        $question = $agent->lastInput->getMessages()[0];
        $this->assertSame(self::MESSAGE_ID, $question->getId()->toRfc4122());
        $this->assertSame('2026-11-27T09:00:00.000+00:00', $question->getMetadata()->get('created_at'));
    }

    public function testReturnsTheSourcesOncePerSection(): void
    {
        $assistant = $this->assistant(new FakeAgent('Utilise #[Route].', new SourceCollection([
            new ToolSource('Routing > Creating Routes', 'https://symfony.com/doc/8.1/routing.html#creating-routes', 'Use the #[Route] attribute.'),
            new ToolSource('Controller > Redirecting', 'https://symfony.com/doc/8.1/controller.html#redirecting', 'Redirecting'),
            new ToolSource('Routing > Creating Routes', 'https://symfony.com/doc/8.1/routing.html#creating-routes', 'Route names.'),
            new ToolSource('Routing > Route Parameters', 'https://symfony.com/doc/8.1/routing.html#route-parameters', 'Route Parameters'),
        ])));

        $this->assertEquals(new Reply('Utilise #[Route].', [
            new Source('Routing > Creating Routes', 'https://symfony.com/doc/8.1/routing.html#creating-routes'),
            new Source('Controller > Redirecting', 'https://symfony.com/doc/8.1/controller.html#redirecting'),
            new Source('Routing > Route Parameters', 'https://symfony.com/doc/8.1/routing.html#route-parameters'),
        ]), $assistant->reply(self::CHAT_ID, self::MESSAGE_ID, 'Comment déclarer une route ?'));
    }

    public function testRepliesWithoutContentWhenTheModelIgnoresTheSearchLimit(): void
    {
        $assistant = $this->assistant(new FakeAgent('Ignoré', null, new MaxIterationsExceededException(4)));

        $this->assertEquals(new Reply(null), $assistant->reply(self::CHAT_ID, self::MESSAGE_ID, 'Comment configurer un agent avec Symfony AI ?'));
    }

    public function testRefusesAReplyThatIsNotText(): void
    {
        $assistant = $this->assistant(new FakeAgent(new \stdClass()));

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessageIsOrContains('The agent must answer with text, stdClass given.');

        $assistant->reply(self::CHAT_ID, self::MESSAGE_ID, 'Salut');
    }

    public function testReturnsNoSourceWhenTheToolWasNotCalled(): void
    {
        $assistant = $this->assistant(new FakeAgent('Bonjour !'));

        $this->assertSame([], $assistant->reply(self::CHAT_ID, self::MESSAGE_ID, 'Salut')->sources);
    }

    public function testRefusesSourcesThatAreNotACollection(): void
    {
        $assistant = $this->assistant(new FakeAgent('Bonjour !', ['routing.html']));

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessageIsOrContains('The agent sources must be a Symfony\\AI\\Agent\\Toolbox\\Source\\SourceCollection, array given.');

        $assistant->reply(self::CHAT_ID, self::MESSAGE_ID, 'Salut');
    }

    public function testConflictsWhenTheChatChangedMeanwhile(): void
    {
        $conflict = new ConflictException();
        $assistant = $this->assistant(new FakeAgent('Ignoré', null, $conflict));

        try {
            $assistant->reply(self::CHAT_ID, self::MESSAGE_ID, 'Salut');
            self::fail('The chat was expected to conflict.');
        } catch (ChatConflictException $exception) {
            $this->assertSame($conflict, $exception->getPrevious());
        }
    }

    public function testIsUnavailableWhenTheModelIsRateLimited(): void
    {
        $rateLimit = new RateLimitExceededException();
        $assistant = $this->assistant(new FakeAgent('Ignoré', null, $rateLimit));

        $this->assertSame($rateLimit, $this->unavailability($assistant)->getPrevious());
    }

    private function assistant(FakeAgent $agent): AiAssistant
    {
        return new AiAssistant($agent, new FakeClock(new \DateTimeImmutable('2026-11-27 09:00:00+00:00')));
    }

    private function unavailability(AiAssistant $assistant): AssistantUnavailableException
    {
        try {
            $assistant->reply(self::CHAT_ID, self::MESSAGE_ID, 'Salut');
        } catch (AssistantUnavailableException $exception) {
            return $exception;
        }

        self::fail('The assistant was expected to be unavailable.');
    }
}
