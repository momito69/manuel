<?php

declare(strict_types=1);

namespace App\Tests\Chat\Presentation\Http\Controller;

use App\Tests\Chat\Presentation\Http\ApiDocumentAssertionsTrait;
use App\Tests\Chat\Presentation\Http\OidcToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\AI\Platform\Message\Message;
use Symfony\AI\Platform\Message\MessageBag;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Uid\Factory\MockUuidFactory;
use Symfony\Component\Uid\UuidV7;

final class ChatControllerTest extends WebTestCase
{
    use ApiDocumentAssertionsTrait;
    use ClockSensitiveTrait;

    private MockUuidFactory $uuids;

    protected function setUp(): void
    {
        $this->uuids = new MockUuidFactory([
            UuidV7::fromString('019ac000-0000-7000-8000-000000000001'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000002'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000003'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000004'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000005'),
            UuidV7::fromString('019ac000-0000-7000-8000-000000000006'),
        ]);
    }

    public function testCreatesAChatUnderTheIdOfTheClientAndAnswersItsLocation(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->uuids->create()->toRfc4122();

        $this->post($client, ['id' => $id, 'title' => '  Routing basics  ']);

        $this->assertResponseStatusCodeSame(201);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertResponseHeaderSame('Location', '/api/v1/chats/'.$id);
        $this->assertSame('', $client->getResponse()->getContent());
        $client->request('GET', '/api/v1/chats');
        $chats = $this->chatsOf($client);
        $this->assertSame([$id], array_column($chats, 'id'));
        $this->assertSame(['  Routing basics  '], array_column($chats, 'title'));
    }

    public function testACreatedChatIsTitledNewChatWhenTheBodyGivesNoTitle(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();

        $this->create($client);

        $client->request('GET', '/api/v1/chats');
        $this->assertSame(['New chat'], array_column($this->chatsOf($client), 'title'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidIds(): iterable
    {
        yield 'id missing' => [['title' => 'Routing']];
        yield 'empty body' => [[]];
        yield 'blank id' => [['id' => '']];
        yield 'id not a UUID' => [['id' => 'abc']];
        yield 'UUID version 4' => [['id' => 'f47ac10b-58cc-4372-a567-0e02b2c3d479']];
        yield 'id not a string' => [['id' => 12]];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidIds')]
    public function testAnInvalidIdIsRejected(array $body): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();

        $client->request('POST', '/api/v1/chats', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode((object) $body, \JSON_THROW_ON_ERROR));

        $this->assertResponseStatusCodeSame(422);
        $this->assertResponseMatchesTheApiDocument();
        $violations = $this->decode($client)['violations'];
        $this->assertIsArray($violations);
        $this->assertIsArray($violations[0]);
        $this->assertSame('id', $violations[0]['propertyPath']);
        $client->request('GET', '/api/v1/chats');
        $this->assertSame([], $this->chatsOf($client));
    }

    public function testACreationWithoutBodyIsABadRequest(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);

        $client->request('POST', '/api/v1/chats');

        $this->assertResponseStatusCodeSame(400);
        $this->assertResponseMatchesTheApiDocument();
    }

    public function testAnIdInUpperCaseIsTheSameChatAndItsLocationIsInLowerCase(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->uuids->create()->toRfc4122();

        $this->post($client, ['id' => strtoupper($id)]);

        $this->assertResponseStatusCodeSame(201);
        $this->assertResponseHeaderSame('Location', '/api/v1/chats/'.$id);
        $this->post($client, ['id' => $id]);
        $this->assertResponseStatusCodeSame(204);
    }

    public function testCreatingAChatAgainLeavesItAsItIs(): void
    {
        $clock = self::mockTime();
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);

        $this->post($client, ['id' => $id]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame('', $client->getResponse()->getContent());
        $client->request('GET', '/api/v1/chats');
        $this->assertSame([$id], array_column($this->chatsOf($client), 'id'));

        $clock->sleep(60);
        $this->put($client, $id, ['title' => 'Routing', 'pinned' => true]);
        $client->request('GET', '/api/v1/chats');
        $renamed = $this->chatsOf($client);
        $clock->sleep(60);

        $this->post($client, ['id' => $id, 'title' => 'New chat']);

        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $client->request('GET', '/api/v1/chats');
        $chats = $this->chatsOf($client);
        $this->assertSame($renamed, $chats);
        $this->assertIsArray($chats[0]);
        $this->assertSame('Routing', $chats[0]['title']);
        $this->assertNotNull($chats[0]['pinnedAt']);
    }

    public function testCreatingUnderTheIdOfAChatOfAnotherUserIsAConflict(): void
    {
        $alice = OidcToken::for('alice');
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.$alice]);
        $client->disableReboot();
        $id = $this->uuids->create()->toRfc4122();
        $this->post($client, ['id' => $id, 'title' => 'Routing secrets']);
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for('bob'));

        $this->post($client, ['id' => $id, 'title' => 'Mine']);

        $this->assertResponseStatusCodeSame(409);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertStringNotContainsString('Routing secrets', (string) $client->getResponse()->getContent());
        $client->request('GET', '/api/v1/chats');
        $this->assertSame([], $this->chatsOf($client));
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.$alice);
        $client->request('GET', '/api/v1/chats');
        $this->assertSame(['Routing secrets'], array_column($this->chatsOf($client), 'title'));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function invalidTitles(): iterable
    {
        yield 'blank title' => ['   '];
        yield 'title too long' => [str_repeat('a', 256)];
        yield 'title not a string' => [null];
    }

    #[DataProvider('invalidTitles')]
    public function testAnInvalidTitleIsRejected(mixed $title): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);

        $this->post($client, ['id' => $this->uuids->create()->toRfc4122(), 'title' => $title]);

        $this->assertResponseStatusCodeSame(422);
        $this->assertResponseMatchesTheApiDocument();
        $violations = $this->decode($client)['violations'];
        $this->assertIsArray($violations);
        $this->assertIsArray($violations[0]);
        $this->assertSame('title', $violations[0]['propertyPath']);
    }

    public function testListsTheChatsOfTheUserNewestFirst(): void
    {
        $user = 'alice';
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for($user)]);
        $client->disableReboot();
        $first = $this->create($client);
        $last = $this->create($client);
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for('bob'));
        $this->create($client);
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for($user));

        $client->request('GET', '/api/v1/chats');

        $this->assertResponseIsSuccessful();
        $this->assertResponseMatchesTheApiDocument();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');
        $data = $this->decode($client);
        $this->assertSame(['chats', 'next'], array_keys($data));
        $this->assertNull($data['next']);
        $chats = $data['chats'];
        $this->assertIsArray($chats);
        $this->assertSame([$last, $first], array_column($chats, 'id'));
        $this->assertIsArray($chats[0]);
        $this->assertSame(['id', 'title', 'createdAt', 'updatedAt', 'pinnedAt'], array_keys($chats[0]));
        $this->assertSame('New chat', $chats[0]['title']);
        $this->assertSame($chats[0]['createdAt'], $chats[0]['updatedAt']);
        $this->assertNull($chats[0]['pinnedAt']);
    }

    public function testFollowsTheNextCursorUpToTheLastPage(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $created = [];
        for ($i = 0; $i < 5; ++$i) {
            $created[] = $this->create($client);
        }

        $listed = [];
        $query = ['limit' => 2];
        do {
            $client->request('GET', '/api/v1/chats', $query);
            $this->assertResponseIsSuccessful();
            $this->assertResponseMatchesTheApiDocument();
            $data = $this->decode($client);
            $this->assertIsArray($data['chats']);
            $this->assertLessThanOrEqual(2, \count($data['chats']));
            $listed = [...$listed, ...array_column($data['chats'], 'id')];
            $query['before'] = $data['next'];
        } while (null !== $data['next']);

        $this->assertSame(array_reverse($created), $listed);
    }

    /**
     * @return iterable<string, array{array<string, string>, string}>
     */
    public static function invalidQueries(): iterable
    {
        yield 'empty page' => [['limit' => '0'], 'limit'];
        yield 'page too long' => [['limit' => '101'], 'limit'];
        yield 'limit not a number' => [['limit' => 'ten'], 'limit'];
        yield 'cursor not returned by the API' => [['before' => 'abc'], 'before'];
        yield 'pinned neither true nor false' => [['pinned' => 'maybe'], 'pinned'];
    }

    /**
     * @param array<string, string> $query
     */
    #[DataProvider('invalidQueries')]
    public function testAnInvalidQueryIsABadRequest(array $query, string $property): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);

        $client->request('GET', '/api/v1/chats', $query);

        $this->assertResponseStatusCodeSame(400);
        $this->assertResponseMatchesTheApiDocument();
        $violations = $this->decode($client)['violations'];
        $this->assertIsArray($violations);
        $this->assertIsArray($violations[0]);
        $this->assertSame($property, $violations[0]['propertyPath']);
    }

    public function testDeletesAChatOnce(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);
        $store = self::getContainer()->get('ai.message_store.doctrine.dbal.chat');
        $store->save(MessageBag::forId(UuidV7::fromString($id), Message::ofUser('Comment déclarer une route ?')));

        $client->request('DELETE', '/api/v1/chats/'.$id);

        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame('', $client->getResponse()->getContent());
        $this->assertCount(0, $store->load(UuidV7::fromString($id)));

        $client->request('DELETE', '/api/v1/chats/'.$id);

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
    }

    public function testDeletingTheChatOfAnotherUserIsNotFound(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for('bob'));

        $client->request('DELETE', '/api/v1/chats/'.$id);

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
    }

    public function testReadsAChatOfTheUserOnItsOwn(): void
    {
        $clock = self::mockTime();
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);
        $clock->sleep(60);
        $this->put($client, $id, ['title' => 'Routing', 'pinned' => true]);
        $client->request('GET', '/api/v1/chats');
        $listed = $this->chatsOf($client)[0] ?? null;

        $client->request('GET', '/api/v1/chats/'.$id);

        $this->assertResponseIsSuccessful();
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame([
            'id' => $id,
            'title' => 'Routing',
            'createdAt' => $clock->now()->modify('-60 seconds')->format(\DateTimeInterface::ATOM),
            'updatedAt' => $clock->now()->format(\DateTimeInterface::ATOM),
            'pinnedAt' => $clock->now()->format(\DateTimeInterface::ATOM),
        ], $this->decode($client));
        $this->assertSame($listed, $this->decode($client));
    }

    public function testTheLocationOfACreationLeadsToTheChat(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->uuids->create()->toRfc4122();
        $this->post($client, ['id' => $id, 'title' => 'Routing']);
        $location = $client->getResponse()->headers->get('Location');
        $this->assertIsString($location);

        $client->request('GET', $location);

        $this->assertResponseIsSuccessful();
        $this->assertSame($id, $this->decode($client)['id'] ?? null);
        $this->assertSame('Routing', $this->decode($client)['title'] ?? null);
    }

    public function testTheChatOfAnotherUserReadsAsAnUnknownOne(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->uuids->create()->toRfc4122();
        $this->post($client, ['id' => $id, 'title' => 'Routing secrets']);
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for('bob'));

        $client->request('GET', '/api/v1/chats/'.$id);
        $theirs = $this->problem($client);
        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertStringNotContainsString('Routing secrets', (string) $client->getResponse()->getContent());
        $client->request('GET', '/api/v1/chats/'.$this->uuids->create()->toRfc4122());

        $this->assertResponseStatusCodeSame(404);
        $this->assertSame($theirs, $this->problem($client));
    }

    public function testPinsAChatApartFromTheOthersAndUnpinsIt(): void
    {
        $clock = self::mockTime();
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $first = $this->create($client);
        $last = $this->create($client);
        $clock->sleep(60);

        $this->put($client, $first, ['title' => 'New chat', 'pinned' => true]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame('', $client->getResponse()->getContent());
        $client->request('GET', '/api/v1/chats');
        $chats = $this->chatsOf($client);
        $this->assertSame([$last, $first], array_column($chats, 'id'));
        $this->assertIsArray($chats[0]);
        $this->assertIsArray($chats[1]);
        $this->assertNull($chats[0]['pinnedAt']);
        $this->assertIsString($chats[1]['pinnedAt']);
        $this->assertNotFalse(\DateTimeImmutable::createFromFormat(\DateTimeInterface::ATOM, $chats[1]['pinnedAt']));
        $this->assertSame($clock->now()->format(\DateTimeInterface::ATOM), $chats[1]['pinnedAt']);
        $this->assertSame($chats[1]['pinnedAt'], $chats[1]['updatedAt']);
        $this->assertSame('New chat', $chats[1]['title']);
        $this->assertNotSame($chats[1]['createdAt'], $chats[1]['updatedAt']);
        $clock->sleep(60);
        $client->request('GET', '/api/v1/chats', ['pinned' => 'true']);
        $this->assertSame([$first], array_column($this->chatsOf($client), 'id'));
        $client->request('GET', '/api/v1/chats', ['pinned' => 'false']);
        $this->assertSame([$last], array_column($this->chatsOf($client), 'id'));

        $this->put($client, $first, ['title' => 'New chat', 'pinned' => false]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $client->request('GET', '/api/v1/chats');
        $chats = $this->chatsOf($client);
        $this->assertSame([$last, $first], array_column($chats, 'id'));
        $this->assertSame([null, null], array_column($chats, 'pinnedAt'));
        $this->assertIsArray($chats[1]);
        $this->assertSame($clock->now()->format(\DateTimeInterface::ATOM), $chats[1]['updatedAt']);
        $client->request('GET', '/api/v1/chats', ['pinned' => 'true']);
        $this->assertSame([], $this->chatsOf($client));
    }

    public function testADeletedChatLeavesThePinnedOnes(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);
        $this->put($client, $id, ['title' => 'New chat', 'pinned' => true]);
        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $client->request('GET', '/api/v1/chats', ['pinned' => 'true']);
        $this->assertSame([$id], array_column($this->chatsOf($client), 'id'));

        $client->request('DELETE', '/api/v1/chats/'.$id);

        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $client->request('GET', '/api/v1/chats', ['pinned' => 'true']);
        $this->assertSame([], $this->chatsOf($client));
    }

    public function testUpdatingTheChatOfAnotherUserIsNotFound(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for('bob'));

        $this->put($client, $id, ['title' => 'New chat', 'pinned' => true]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidChats(): iterable
    {
        yield 'pin missing' => [['title' => 'New chat']];
        yield 'pin not a boolean' => [['title' => 'New chat', 'pinned' => 'yes']];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidChats')]
    public function testAnInvalidPinIsRejected(array $body): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);

        $this->put($client, $id, $body);

        $this->assertResponseStatusCodeSame(422);
        $this->assertResponseMatchesTheApiDocument();
        $violations = $this->decode($client)['violations'];
        $this->assertIsArray($violations);
        $this->assertIsArray($violations[0]);
        $this->assertSame('pinned', $violations[0]['propertyPath']);
    }

    public function testRenamesAChatAndKeepsTheSpacesAroundTheTitle(): void
    {
        $clock = self::mockTime();
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);
        $clock->sleep(60);
        $renamedAt = $clock->now()->format(\DateTimeInterface::ATOM);

        $this->put($client, $id, ['title' => '  Routing  ', 'pinned' => false]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertSame('', $client->getResponse()->getContent());
        $client->request('GET', '/api/v1/chats');
        $chat = $this->chatsOf($client)[0];
        $this->assertIsArray($chat);
        $this->assertSame('  Routing  ', $chat['title']);
        $this->assertSame($renamedAt, $chat['updatedAt']);
        $this->assertNull($chat['pinnedAt']);

        $clock->sleep(60);
        $this->put($client, $id, ['title' => '  Routing  ', 'pinned' => false]);

        $this->assertResponseStatusCodeSame(204);
        $client->request('GET', '/api/v1/chats');
        $chat = $this->chatsOf($client)[0];
        $this->assertIsArray($chat);
        $this->assertSame($renamedAt, $chat['updatedAt']);
    }

    public function testRenamesAndPinsAChatAtOnceAndAcceptsATitleOfTheMaximumLength(): void
    {
        $clock = self::mockTime();
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);
        $clock->sleep(60);
        $title = str_repeat('a', 255);

        $this->put($client, $id, ['title' => $title, 'pinned' => true]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertResponseMatchesTheApiDocument();
        $client->request('GET', '/api/v1/chats', ['pinned' => 'true']);
        $chat = $this->chatsOf($client)[0];
        $this->assertIsArray($chat);
        $this->assertSame($title, $chat['title']);
        $this->assertSame($clock->now()->format(\DateTimeInterface::ATOM), $chat['pinnedAt']);
        $this->assertSame($chat['pinnedAt'], $chat['updatedAt']);
    }

    public function testRenamingAPinnedChatKeepsItPinnedSinceItsFirstPin(): void
    {
        $clock = self::mockTime();
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);
        $this->put($client, $id, ['title' => 'New chat', 'pinned' => true]);
        $pinnedAt = $clock->now()->format(\DateTimeInterface::ATOM);
        $clock->sleep(60);

        $this->put($client, $id, ['title' => 'Routing', 'pinned' => true]);

        $this->assertResponseStatusCodeSame(204);
        $client->request('GET', '/api/v1/chats', ['pinned' => 'true']);
        $chat = $this->chatsOf($client)[0];
        $this->assertIsArray($chat);
        $this->assertSame('Routing', $chat['title']);
        $this->assertSame($pinnedAt, $chat['pinnedAt']);
        $this->assertSame($clock->now()->format(\DateTimeInterface::ATOM), $chat['updatedAt']);
    }

    public function testRenamingTheChatOfAnotherUserIsNotFound(): void
    {
        $alice = OidcToken::for('alice');
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.$alice]);
        $client->disableReboot();
        $id = $this->create($client);
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.OidcToken::for('bob'));

        $this->put($client, $id, ['title' => 'Mine', 'pinned' => false]);

        $this->assertResponseStatusCodeSame(404);
        $this->assertResponseMatchesTheApiDocument();
        $client->setServerParameter('HTTP_AUTHORIZATION', 'Bearer '.$alice);
        $client->request('GET', '/api/v1/chats');
        $this->assertSame(['New chat'], array_column($this->chatsOf($client), 'title'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidRenames(): iterable
    {
        yield 'title missing' => [['pinned' => false]];
        yield 'blank title' => [['title' => '', 'pinned' => false]];
        yield 'title of spaces' => [['title' => '   ', 'pinned' => false]];
        yield 'title too long' => [['title' => str_repeat('a', 256), 'pinned' => false]];
        yield 'title too long with its spaces' => [['title' => ' '.str_repeat('a', 255).' ', 'pinned' => false]];
        yield 'title not a string' => [['title' => 12, 'pinned' => false]];
    }

    /**
     * @param array<string, mixed> $body
     */
    #[DataProvider('invalidRenames')]
    public function testAnInvalidTitleIsRejectedOnRename(array $body): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);
        $client->disableReboot();
        $id = $this->create($client);

        $this->put($client, $id, $body);

        $this->assertResponseStatusCodeSame(422);
        $this->assertResponseMatchesTheApiDocument();
        $violations = $this->decode($client)['violations'];
        $this->assertIsArray($violations);
        $this->assertIsArray($violations[0]);
        $this->assertSame('title', $violations[0]['propertyPath']);
        $client->request('GET', '/api/v1/chats');
        $this->assertSame(['New chat'], array_column($this->chatsOf($client), 'title'));
    }

    public function testAnonymousUserIsUnauthorized(): void
    {
        $client = self::createClient();

        $client->request('POST', '/api/v1/chats');

        $this->assertResponseStatusCodeSame(401);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertResponseHeaderSame('WWW-Authenticate', 'Bearer');
    }

    public function testInvalidTokenIsUnauthorized(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer not-a-token']);

        $client->request('POST', '/api/v1/chats');

        $this->assertResponseStatusCodeSame(401);
        $this->assertResponseMatchesTheApiDocument();
        $this->assertResponseHeaderSame('WWW-Authenticate', 'Bearer error="invalid_token",error_description="Invalid credentials."');
    }

    private function create(KernelBrowser $client): string
    {
        $id = $this->uuids->create()->toRfc4122();
        $this->post($client, ['id' => $id]);
        $this->assertResponseStatusCodeSame(201);
        $this->assertResponseMatchesTheApiDocument();

        return $id;
    }

    /**
     * @param array<string, mixed> $body
     */
    private function post(KernelBrowser $client, array $body): void
    {
        $client->request('POST', '/api/v1/chats', server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
    }

    /**
     * @param array<string, mixed> $body
     */
    private function put(KernelBrowser $client, string $id, array $body): void
    {
        $client->request('PUT', '/api/v1/chats/'.$id, server: ['CONTENT_TYPE' => 'application/json'], content: json_encode($body, \JSON_THROW_ON_ERROR));
    }

    /**
     * @return array<mixed>
     *
     * @phpstan-impure
     */
    private function chatsOf(KernelBrowser $client): array
    {
        $this->assertResponseIsSuccessful();
        $this->assertResponseMatchesTheApiDocument();
        $chats = $this->decode($client)['chats'];
        $this->assertIsArray($chats);

        return $chats;
    }

    /**
     * @return array<mixed>
     */
    private function problem(KernelBrowser $client): array
    {
        return array_intersect_key($this->decode($client), array_flip(['type', 'title', 'status', 'detail']));
    }

    /** @return array<mixed> */
    private function decode(KernelBrowser $client): array
    {
        $data = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($data);

        return $data;
    }
}
