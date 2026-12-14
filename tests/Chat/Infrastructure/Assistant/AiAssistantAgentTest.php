<?php

declare(strict_types=1);

namespace App\Tests\Chat\Infrastructure\Assistant;

use App\Chat\Domain\Model\Source;
use App\Chat\Infrastructure\Assistant\AiAssistant;
use App\Chat\Infrastructure\Tool\DocumentationSearchTool;
use App\Documentation\Domain\Model\DocumentationChunk;
use App\Tests\Chat\Fake\FakePlatform;
use App\Tests\Documentation\Fake\FakeDocumentationSearcher;
use Symfony\AI\Platform\Message\AssistantMessage;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\UserMessage;
use Symfony\AI\Platform\Result\TextResult;
use Symfony\AI\Platform\Result\ToolCall;
use Symfony\AI\Platform\Result\ToolCallResult;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Uid\Factory\MockUuidFactory;
use Symfony\Component\Uid\UuidV7;

final class AiAssistantAgentTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private const string CHAT_ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';
    private const string OTHER_CHAT_ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5c';

    private MockUuidFactory $uuids;

    protected function setUp(): void
    {
        $this->uuids = new MockUuidFactory([
            UuidV7::fromString('019ac000-0000-7000-8000-000000000001'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000002'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000003'),
        ]);
    }

    public function testTheAgentSearchesTheDocumentationAndReturnsItsSources(): void
    {
        $searcher = new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'routing.rst', 'Routing', 'Creating Routes', 'Use the #[Route] attribute.', 'https://symfony.com/doc/8.1/routing.html'),
        ]);
        self::getContainer()->set(DocumentationSearchTool::class, new DocumentationSearchTool($searcher));

        $platform = new FakePlatform();
        self::getContainer()->set(FakePlatform::class, $platform);
        $platform->results = [
            new ToolCallResult([new ToolCall('call_1', 'search_documentation', ['query' => 'declare a route'])]),
            new TextResult('Utilise l\'attribut #[Route].'),
        ];

        $reply = self::getContainer()->get(AiAssistant::class)->reply(self::CHAT_ID, $this->uuids->create()->toRfc4122(), 'Comment déclarer une route ?');

        $this->assertSame('Utilise l\'attribut #[Route].', $reply->content);
        $this->assertEquals([new Source('Routing', 'https://symfony.com/doc/8.1/routing.html')], $reply->sources);
        $this->assertSame('declare a route', $searcher->lastQuery);
        $this->assertCount(2, $platform->inputs);
    }

    public function testTheAgentAnswersFromTheChunksOnceTheSearchLimitIsReached(): void
    {
        $searcher = new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'messenger.rst', 'Messenger', 'Transports', 'Configure a transport.', 'https://symfony.com/doc/8.1/messenger.html'),
        ]);
        self::getContainer()->set(DocumentationSearchTool::class, new DocumentationSearchTool($searcher));

        $platform = new FakePlatform();
        self::getContainer()->set(FakePlatform::class, $platform);
        $platform->results = [
            new ToolCallResult([new ToolCall('call_1', 'search_documentation', ['query' => 'asynchronous'])]),
            new ToolCallResult([new ToolCall('call_2', 'search_documentation', ['query' => 'Messenger transport'])]),
            new ToolCallResult([new ToolCall('call_3', 'search_documentation', ['query' => 'Messenger worker'])]),
            new TextResult('Configure un transport Messenger.'),
        ];

        $reply = self::getContainer()->get(AiAssistant::class)->reply(self::CHAT_ID, $this->uuids->create()->toRfc4122(), 'Comment faire de l\'asynchrone ?');

        $this->assertSame('Configure un transport Messenger.', $reply->content);
        $this->assertEquals([new Source('Messenger', 'https://symfony.com/doc/8.1/messenger.html')], $reply->sources);
        $this->assertSame('Messenger transport', $searcher->lastQuery);
        $this->assertCount(4, $platform->inputs);
        $this->assertSame('Search limit reached: answer from the chunks you already have, or say that the documentation does not cover the question.', $this->lastToolResult($platform->inputs[3]));
    }

    public function testTheUserAnswersAClarifyingQuestionInTheSameChat(): void
    {
        $searcher = new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'messenger.rst', 'Messenger', 'Transports', 'Handle messages asynchronously.', 'https://symfony.com/doc/8.1/messenger.html'),
            new DocumentationChunk('8.1', 'components/process.rst', 'The Process Component', 'Running Processes Asynchronously', 'Use start() instead of run().', 'https://symfony.com/doc/8.1/components/process.html'),
            new DocumentationChunk('8.1', 'mercure.rst', 'Mercure', 'Async Dispatching', 'Publish updates asynchronously.', 'https://symfony.com/doc/8.1/mercure.html'),
        ]);
        self::getContainer()->set(DocumentationSearchTool::class, new DocumentationSearchTool($searcher));

        $question = "- Messenger : traite des messages en arrière-plan.\n- Process : lance un processus sans attendre.\n- Mercure : publie des mises à jour.\n\nLequel veux-tu que je détaille ?";
        $platform = new FakePlatform();
        self::getContainer()->set(FakePlatform::class, $platform);
        $platform->results = [
            new ToolCallResult([new ToolCall('call_1', 'search_documentation', ['query' => 'async'])]),
            new TextResult($question),
            new ToolCallResult([new ToolCall('call_2', 'search_documentation', ['query' => 'Messenger asynchronous messages'])]),
            new TextResult('Route tes messages vers un transport async.'),
        ];
        $assistant = self::getContainer()->get(AiAssistant::class);

        $clarification = $assistant->reply(self::CHAT_ID, $this->uuids->create()->toRfc4122(), 'Possible de faire de l\'async en Symfony ?');
        $reply = $assistant->reply(self::CHAT_ID, $this->uuids->create()->toRfc4122(), 'Messenger');

        $this->assertSame($question, $clarification->content);
        $this->assertSame([
            ['user', 'Possible de faire de l\'async en Symfony ?'],
            ['assistant', $question],
            ['user', 'Messenger'],
        ], $this->turns($platform->inputs[2]));
        $this->assertSame('Messenger asynchronous messages', $searcher->lastQuery);
        $this->assertSame('Route tes messages vers un transport async.', $reply->content);
        $this->assertContainsEquals(new Source('Messenger', 'https://symfony.com/doc/8.1/messenger.html'), $reply->sources);
    }

    public function testStoresTheQuestionUnderTheIdOfTheClientDatedByTheServer(): void
    {
        self::mockTime(new \DateTimeImmutable('2026-11-27 09:00:00+00:00'));
        $platform = new FakePlatform();
        self::getContainer()->set(FakePlatform::class, $platform);
        $platform->results = [new TextResult('Utilise l\'attribut #[Route].')];
        $id = $this->uuids->create()->toRfc4122();

        self::getContainer()->get(AiAssistant::class)->reply(self::CHAT_ID, $id, 'Comment déclarer une route ?');

        $question = $this->stored()->getMessages()[0];
        $this->assertSame($id, $question->getId()->toRfc4122());
        $this->assertSame('2026-11-27T09:00:00.000+00:00', $question->getMetadata()->get('created_at'));
    }

    public function testAQuestionAskedAgainIsNotStoredTwice(): void
    {
        $platform = new FakePlatform();
        self::getContainer()->set(FakePlatform::class, $platform);
        $platform->results = [new TextResult('Utilise l\'attribut #[Route].')];
        $question = Message::ofUser('Comment déclarer une route ?')->withId($this->uuids->timeBased()->create());
        self::getContainer()->get('ai.message_store.doctrine.dbal.chat')->save(MessageBag::forId(UuidV7::fromString(self::CHAT_ID), $question));

        $reply = self::getContainer()->get(AiAssistant::class)->reply(self::CHAT_ID, $question->getId()->toRfc4122(), 'Comment déclarer une route ?');

        $this->assertSame('Utilise l\'attribut #[Route].', $reply->content);
        $messages = $this->stored()->getMessages();
        $this->assertCount(2, $messages);
        $this->assertInstanceOf(UserMessage::class, $messages[0]);
        $this->assertSame($question->getId()->toRfc4122(), $messages[0]->getId()->toRfc4122());
        $this->assertInstanceOf(AssistantMessage::class, $messages[1]);
        $this->assertSame('Utilise l\'attribut #[Route].', $messages[1]->asText());
    }

    public function testTheModelSeesThePreviousExchangesOfTheChatOnly(): void
    {
        $platform = new FakePlatform();
        self::getContainer()->set(FakePlatform::class, $platform);
        $platform->results = [
            new TextResult('Utilise l\'attribut #[Route].'),
            new TextResult('Avec #[MapEntity].'),
            new TextResult('Bonjour !'),
        ];
        $assistant = self::getContainer()->get(AiAssistant::class);

        $assistant->reply(self::CHAT_ID, $this->uuids->create()->toRfc4122(), 'Comment déclarer une route ?');
        $assistant->reply(self::CHAT_ID, $this->uuids->create()->toRfc4122(), 'Et avec Doctrine ?');
        $assistant->reply(self::OTHER_CHAT_ID, $this->uuids->create()->toRfc4122(), 'Salut');

        $this->assertSame([
            ['user', 'Comment déclarer une route ?'],
            ['assistant', 'Utilise l\'attribut #[Route].'],
            ['user', 'Et avec Doctrine ?'],
        ], $this->turns($platform->inputs[1]));
        $this->assertSame([['user', 'Salut']], $this->turns($platform->inputs[2]));
    }

    private function stored(): MessageBag
    {
        return self::getContainer()->get('ai.message_store.doctrine.dbal.chat')->load(UuidV7::fromString(self::CHAT_ID));
    }

    /**
     * @param array<string|int, mixed>|string|object $input
     *
     * @return array<array{mixed, mixed}>
     */
    private function turns(array|string|object $input): array
    {
        $this->assertIsArray($input);
        $this->assertIsArray($input['messages'] ?? null);
        $turns = [];
        foreach ($input['messages'] as $message) {
            $this->assertIsArray($message);
            if ('system' !== ($message['role'] ?? null)) {
                $turns[] = [$message['role'] ?? null, $message['content'] ?? null];
            }
        }

        return $turns;
    }

    /**
     * @param array<string|int, mixed>|string|object $input
     */
    private function lastToolResult(array|string|object $input): mixed
    {
        $this->assertIsArray($input);
        $this->assertIsArray($input['messages'] ?? null);
        $last = end($input['messages']);
        $this->assertIsArray($last);
        $this->assertSame('tool', $last['role'] ?? null);

        return $last['content'] ?? null;
    }
}
