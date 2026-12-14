<?php

declare(strict_types=1);

namespace App\Tests\Chat\Presentation\Http\Controller;

use App\Chat\Domain\Exception\AssistantUnavailableException;
use App\Chat\Domain\Exception\ChatConflictException;
use App\Chat\Domain\Model\Reply;
use App\Chat\Domain\Model\Source;
use App\Chat\Infrastructure\Assistant\AiAssistant;
use App\Tests\Chat\Fake\FakeAssistant;
use App\Tests\Chat\Presentation\Http\ApiDocumentAssertionsTrait;
use App\Tests\Chat\Presentation\Http\OidcToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\AI\Agent\Toolbox\Source\Source as AgentSource;
use Symfony\AI\Agent\Toolbox\Source\SourceCollection;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\AI\Platform\Message\MessageInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Uid\AbstractUid;
use Symfony\Component\Uid\Factory\MockUuidFactory;
use Symfony\Component\Uid\TimeBasedUidInterface;
use Symfony\Component\Uid\UuidV7;

final class MessageControllerTest extends WebTestCase
{
    use ApiDocumentAssertionsTrait;

    private const string UNKNOWN_CHAT_ID = '0195b1a2-6d3e-7c4f-8a9b-0c1d2e3f4a5b';

    private KernelBrowser $client;
    private string $chatId;
    private FakeAssistant $assistant;
    private MockUuidFactory $uuids;

    protected function setUp(): void
    {
        $this->uuids = new MockUuidFactory([
            UuidV7::fromString('019ac000-0000-7000-8000-000000000001'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000002'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000003'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000004'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000005'),
        ]);
        $this->client = self::createClient(server: [
            'HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice'),
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $this->client->disableReboot();
        $this->assistant = new FakeAssistant(new Reply('Manuel répond aux questions sur Symfony.', [
            new Source('Routing', 'https://symfony.com/doc/8.1/routing.html'),
        ]));
        self::getContainer()->set(AiAssistant::class, $this->assistant);

        $this->chatId = $this->uuids->create()->toRfc4122();
        $this->client->request('POST', '/api/v1/chats', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['id' => $this->chatId], \JSON_THROW_ON_ERROR));
        $this->assertResponseStatusCodeSame(201);
    }

    public function testMessageReturnsTheAssistantReply(): void
    {
        $this->post(['id' => $this->uuids->create()->toRfc4122(), 'content' => 'Présente Manuel.']);

        $this->assertResponseIsSuccessful();
        $this->assertResponseMatchesTheApiDocument();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');
        $this->assertSame([
            'content' => 'Manuel répond aux questions sur Symfony.',
            'sources' => [['title' => 'Routing', 'url' => 'https://symfony.com/doc/8.1/routing.html']],
        ], $this->decode());
        $this->assertSame($this->chatId, $this->assistant->lastChatId);
        $this->assertSame('Présente Manuel.', $this->assistant->lastMessage);
    }

    public function testListsTheMessagesOfTheChat(): void
    {
        $question = Message::ofUser('Comment déclarer une route ?')->withId($this->messageId());
        $answer = Message::ofAssistant('Utilise #[Route].')->withId($this->messageId());
        $answer->getMetadata()->add('sources', new SourceCollection([new AgentSource('Routing', 'https://symfony.com/doc/8.1/routing.html', 'Use the #[Route] attribute.')]));
        self::getContainer()->get('ai.message_store.doctrine.dbal.chat')->save(MessageBag::forId(UuidV7::fromString($this->chatId), $question, $answer));

        $this->client->request('GET', $this->url());

        $this->assertResponseIsSuccessful();
        $this->assertResponseMatchesTheApiDocument();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');
        $this->assertSame(['messages' => [
            [
                'id' => $question->getId()->toRfc4122(),
                'role' => 'user',
                'content' => 'Comment déclarer une route ?',
                'sources' => [],
                'createdAt' => $question->getId()->getDateTime()->format(\DateTimeInterface::RFC3339),
            ],
            [
                'id' => $answer->getId()->toRfc4122(),
                'role' => 'assistant',
                'content' => 'Utilise #[Route].',
                'sources' => [['title' => 'Routing', 'url' => 'https://symfony.com/doc/8.1/routing.html']],
                'createdAt' => $answer->getId()->getDateTime()->format(\DateTimeInterface::RFC3339),
            ],
        ]], $this->decode());
    }

    public function testListsAQuestionDatedByTheServerWhateverItsId(): void
    {
        $question = Message::ofUser('Comment déclarer une route ?')->withId(new MockUuidFactory(['016f5e66-e800-7000-8000-000000000001'])->timeBased()->create());
        $question->getMetadata()->add('created_at', '2026-11-27T09:00:00.000+00:00');
        $this->store($this->chatId, $question);

        $this->client->request('GET', $this->url());

        $this->assertResponseIsSuccessful();
        $messages = $this->decode()['messages'] ?? null;
        $this->assertIsArray($messages);
        $this->assertIsArray($messages[0] ?? null);
        $this->assertSame('2026-11-27T09:00:00+00:00', $messages[0]['createdAt'] ?? null);
    }

    public function testEmptyChatListsNoMessage(): void
    {
        $this->client->request('GET', $this->url());

        $this->assertResponseIsSuccessful();
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame(['messages' => []], $this->decode());
    }

    public function testMessagesOfAnotherUserAreNotFound(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for('bob'));

        $this->client->request('GET', $this->url());

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
    }

    public function testMessagesOfAnUnknownChatAreNotFound(): void
    {
        $this->client->request('GET', $this->url(self::UNKNOWN_CHAT_ID));

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
    }

    public function testMessagesOfAnInvalidChatIdAreNotFound(): void
    {
        $this->client->request('GET', $this->url('not-a-uuid'));

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument('/api/v1/chats/{id}/messages');
    }

    public function testUnknownChatIsNotFound(): void
    {
        $this->post(['id' => $this->uuids->create()->toRfc4122(), 'content' => 'Présente Manuel.'], self::UNKNOWN_CHAT_ID);

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertNull($this->assistant->lastMessage);
    }

    public function testChatOfAnotherUserIsNotFound(): void
    {
        $this->client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for('bob'));

        $this->post(['id' => $this->uuids->create()->toRfc4122(), 'content' => 'Présente Manuel.']);

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertNull($this->assistant->lastMessage);
    }

    public function testUnansweredMessageReturnsANullReply(): void
    {
        $this->assistant->reply = new Reply(null);

        $this->post(['id' => $this->uuids->create()->toRfc4122(), 'content' => 'Comment tout faire ?']);

        $this->assertResponseIsSuccessful();
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame(['content' => null, 'sources' => []], $this->decode());
    }

    public function testUnavailableAssistantAnswersTooManyRequests(): void
    {
        $this->assistant->failure = new AssistantUnavailableException();

        $this->post(['id' => $this->uuids->create()->toRfc4122(), 'content' => 'Présente Manuel.']);

        $this->assertResponseStatusCodeSame(429);
        $this->assertResponseMatchesTheApiDocument();
    }

    public function testConflictingMessageAnswersConflict(): void
    {
        $this->assistant->failure = new ChatConflictException();

        $this->post(['id' => $this->uuids->create()->toRfc4122(), 'content' => 'Présente Manuel.']);

        $this->assertResponseStatusCodeSame(409);
        $this->assertResponseMatchesTheApiDocument();
    }

    public function testSendsAMessageUnderTheIdOfTheClient(): void
    {
        $id = $this->uuids->create()->toRfc4122();

        $this->post(['id' => $id, 'content' => 'Présente Manuel.']);

        $this->assertResponseIsSuccessful();
        $this->assertSame($id, $this->assistant->lastMessageId);
    }

    /** @param array<string, mixed> $payload */
    #[DataProvider('invalidIds')]
    public function testAMessageWithoutAValidIdIsRejected(array $payload): void
    {
        $this->post($payload);

        $this->assertResponseStatusCodeSame(422);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame('id', $this->violatedProperty());
        $this->assertNull($this->assistant->lastMessage);
    }

    /** @return iterable<string, array{array<string, mixed>}> */
    public static function invalidIds(): iterable
    {
        yield 'id missing' => [['content' => 'Présente Manuel.']];
        yield 'blank id' => [['id' => '', 'content' => 'Présente Manuel.']];
        yield 'id not a UUID' => [['id' => 'not-a-uuid', 'content' => 'Présente Manuel.']];
        yield 'id of another UUID version' => [['id' => 'f47ac10b-58cc-4372-a567-0e02b2c3d479', 'content' => 'Présente Manuel.']];
        yield 'id not a string' => [['id' => 12, 'content' => 'Présente Manuel.']];
    }

    public function testSendingAMessageAgainReturnsTheStoredReply(): void
    {
        $question = Message::ofUser('Comment déclarer une route ?')->withId($this->messageId());
        $answer = Message::ofAssistant('Utilise #[Route].')->withId($this->messageId());
        $answer->getMetadata()->add('sources', new SourceCollection([new AgentSource('Routing', 'https://symfony.com/doc/8.1/routing.html', 'Use the #[Route] attribute.')]));
        $this->store($this->chatId, $question, $answer);

        $this->post(['id' => $question->getId()->toRfc4122(), 'content' => 'Comment déclarer une route ?']);

        $this->assertResponseIsSuccessful();
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame([
            'content' => 'Utilise #[Route].',
            'sources' => [['title' => 'Routing', 'url' => 'https://symfony.com/doc/8.1/routing.html']],
        ], $this->decode());
        $this->assertNull($this->assistant->lastMessage);
    }

    public function testSendingAgainAQuestionLeftUnansweredAsksTheAssistant(): void
    {
        $question = Message::ofUser('Comment déclarer une route ?')->withId($this->messageId());
        $this->store($this->chatId, Message::ofUser('Présente Manuel.')->withId($this->messageId()), Message::ofAssistant('Manuel répond.')->withId($this->messageId()), $question);

        $this->post(['id' => $question->getId()->toRfc4122(), 'content' => 'Comment déclarer une route ?']);

        $this->assertResponseIsSuccessful();
        $this->assertSame('Manuel répond aux questions sur Symfony.', $this->decode()['content'] ?? null);
        $this->assertSame($question->getId()->toRfc4122(), $this->assistant->lastMessageId);
    }

    #[DataProvider('takenIds')]
    public function testAnIdOfAnotherMessageOfTheChatIsAConflict(int $taken, string $content): void
    {
        $messages = [
            Message::ofUser('Comment déclarer une route ?')->withId($this->messageId()),
            Message::ofAssistant('Utilise #[Route].')->withId($this->messageId()),
            Message::ofUser('Comment tout faire ?')->withId($this->messageId()),
            Message::ofUser('Et avec Doctrine ?')->withId($this->messageId()),
        ];
        $this->store($this->chatId, ...$messages);

        $this->post(['id' => $messages[$taken]->getId()->toRfc4122(), 'content' => $content]);

        $this->assertResponseStatusCodeSame(409);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertNull($this->assistant->lastMessage);
    }

    /** @return iterable<string, array{int, string}> */
    public static function takenIds(): iterable
    {
        yield 'id of a question, other content' => [0, 'Comment mettre une page en cache ?'];
        yield 'id of a reply' => [1, 'Utilise #[Route].'];
        yield 'id of an unanswered question followed by another' => [2, 'Comment tout faire ?'];
    }

    public function testTheIdOfTheLastReplyIsAConflict(): void
    {
        $answer = Message::ofAssistant('Utilise #[Route].')->withId($this->messageId());
        $this->store($this->chatId, Message::ofUser('Comment déclarer une route ?')->withId($this->messageId()), $answer);

        $this->post(['id' => $answer->getId()->toRfc4122(), 'content' => 'Utilise #[Route].']);

        $this->assertResponseStatusCodeSame(409);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertNull($this->assistant->lastMessage);
    }

    public function testAnIdUsedInAnotherChatIsAccepted(): void
    {
        $otherChatId = $this->uuids->create()->toRfc4122();
        $this->client->request('POST', '/api/v1/chats', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode(['id' => $otherChatId], \JSON_THROW_ON_ERROR));
        $question = Message::ofUser('Comment déclarer une route ?')->withId($this->messageId());
        $this->store($otherChatId, $question, Message::ofAssistant('Utilise #[Route].')->withId($this->messageId()));

        $this->post(['id' => $question->getId()->toRfc4122(), 'content' => 'Comment déclarer une route ?']);

        $this->assertResponseIsSuccessful();
        $this->assertSame($question->getId()->toRfc4122(), $this->assistant->lastMessageId);
    }

    public function testBlankContentIsRejected(): void
    {
        $this->post(['id' => $this->uuids->create()->toRfc4122(), 'content' => '   ']);

        $this->assertResponseStatusCodeSame(422);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertNull($this->assistant->lastMessage);
    }

    public function testMissingContentIsRejected(): void
    {
        $this->post(['id' => $this->uuids->create()->toRfc4122()]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame('content', $this->violatedProperty());
        $this->assertNull($this->assistant->lastMessage);
    }

    public function testMalformedJsonIsRejected(): void
    {
        $this->client->request('POST', $this->url(), server: ['CONTENT_TYPE' => 'application/json'], content: '{not json');

        $this->assertResponseStatusCodeSame(400);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertNull($this->assistant->lastMessage);
    }

    public function testInvalidChatIdIsNotFound(): void
    {
        $this->post(['id' => $this->uuids->create()->toRfc4122(), 'content' => 'Présente Manuel.'], 'not-a-uuid');

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument('/api/v1/chats/{id}/messages');
        $this->assertNull($this->assistant->lastMessage);
    }

    /** @param array<string, mixed> $payload */
    private function post(array $payload, ?string $chatId = null): void
    {
        $this->client->request(
            'POST',
            $this->url($chatId),
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    private function store(string $chatId, MessageInterface ...$messages): void
    {
        self::getContainer()->get('ai.message_store.doctrine.dbal.chat')->save(MessageBag::forId(UuidV7::fromString($chatId), ...$messages));
    }

    private function messageId(): AbstractUid&TimeBasedUidInterface
    {
        return $this->uuids->timeBased()->create();
    }

    private function violatedProperty(): mixed
    {
        $violations = $this->decode()['violations'] ?? null;
        $this->assertIsArray($violations);
        $this->assertIsArray($violations[0] ?? null);

        return $violations[0]['propertyPath'] ?? null;
    }

    private function url(?string $chatId = null): string
    {
        return \sprintf('/api/v1/chats/%s/messages', $chatId ?? $this->chatId);
    }

    /** @return array<mixed> */
    private function decode(): array
    {
        $data = json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);

        return $data;
    }
}
