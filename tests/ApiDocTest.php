<?php

declare(strict_types=1);

namespace App\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\Voter\AuthenticatedVoter;

final class ApiDocTest extends WebTestCase
{
    public function testTheOpenApiDocumentIsPublicAndDescribesTheMessageRoute(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/doc.json');

        $this->assertResponseIsSuccessful();
        $document = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($document);
        $this->assertIsArray($document['paths'] ?? null);
        $messages = $document['paths']['/api/v1/chats/{id}/messages'] ?? null;
        $this->assertIsArray($messages);
        $createMessage = $messages['post'] ?? null;
        $this->assertIsArray($createMessage);
        $this->assertIsArray($createMessage['responses'] ?? null);
        $this->assertArrayHasKey('422', $createMessage['responses']);
        $this->assertIsArray($document['components'] ?? null);
        $this->assertIsArray($document['components']['schemas'] ?? null);
        $messageInput = $document['components']['schemas']['MessageInput'] ?? null;
        $this->assertIsArray($messageInput);
        $this->assertSame(['id', 'content'], $messageInput['required'] ?? null);
        $this->assertIsArray($messageInput['properties'] ?? null);
        $this->assertIsArray($messageInput['properties']['id'] ?? null);
        $this->assertSame('uuid', $messageInput['properties']['id']['format'] ?? null);
    }

    public function testTheOpenApiDocumentDescribesThePagingAndThePinOfTheChats(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/doc.json');

        $document = json_decode((string) $client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($document);
        $this->assertIsArray($document['paths'] ?? null);
        $chats = $document['paths']['/api/v1/chats'] ?? null;
        $this->assertIsArray($chats);
        $listChats = $chats['get'] ?? null;
        $this->assertIsArray($listChats);
        $this->assertIsArray($listChats['parameters'] ?? null);
        $this->assertSame(['limit', 'before', 'pinned'], array_column($listChats['parameters'], 'name'));
        $this->assertIsArray($listChats['parameters'][2]);
        $this->assertIsArray($listChats['parameters'][2]['schema'] ?? null);
        $this->assertSame(['true', 'false'], $listChats['parameters'][2]['schema']['enum'] ?? null);
        $this->assertIsArray($listChats['responses'] ?? null);
        $this->assertArrayHasKey('400', $listChats['responses']);
        $this->assertIsArray($document['components'] ?? null);
        $this->assertIsArray($document['components']['schemas'] ?? null);
        $chatList = $document['components']['schemas']['ChatListOutput'] ?? null;
        $this->assertIsArray($chatList);
        $this->assertSame(['chats', 'next'], $chatList['required'] ?? null);
        $chatItem = $document['components']['schemas']['ChatItemOutput'] ?? null;
        $this->assertIsArray($chatItem);
        $this->assertSame(['id', 'title', 'createdAt', 'updatedAt', 'pinnedAt'], $chatItem['required'] ?? null);
        $this->assertArrayNotHasKey('ChatOutput', $document['components']['schemas']);
        $createChat = $chats['post'] ?? null;
        $this->assertIsArray($createChat);
        $this->assertIsArray($createChat['responses'] ?? null);
        $this->assertEqualsCanonicalizing(['201', '204', '400', '409', '422', '401'], array_map(strval(...), array_keys($createChat['responses'])));
        $this->assertIsArray($createChat['responses']['201']);
        $this->assertArrayNotHasKey('content', $createChat['responses']['201']);
        $this->assertIsArray($createChat['responses']['201']['headers'] ?? null);
        $this->assertArrayHasKey('Location', $createChat['responses']['201']['headers']);
        $this->assertSame(['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/CreateChatInput']]]], $createChat['requestBody'] ?? null);
        $createChatInput = $document['components']['schemas']['CreateChatInput'] ?? null;
        $this->assertIsArray($createChatInput);
        $this->assertSame(['id'], $createChatInput['required'] ?? null);
        $chat = $document['paths']['/api/v1/chats/{id}'] ?? null;
        $this->assertIsArray($chat);
        $getChat = $chat['get'] ?? null;
        $this->assertIsArray($getChat);
        $this->assertIsArray($getChat['responses'] ?? null);
        $this->assertSame([200, 404, 401], array_keys($getChat['responses']));
        $this->assertIsArray($getChat['responses']['200']);
        $this->assertSame(['application/json' => ['schema' => ['$ref' => '#/components/schemas/ChatItemOutput']]], $getChat['responses']['200']['content'] ?? null);
        $updateChat = $chat['put'] ?? null;
        $this->assertIsArray($updateChat);
        $this->assertIsArray($updateChat['responses'] ?? null);
        $this->assertArrayHasKey('404', $updateChat['responses']);
        $this->assertArrayHasKey('422', $updateChat['responses']);
        $this->assertSame(['required' => true, 'content' => ['application/json' => ['schema' => ['$ref' => '#/components/schemas/ChatInput']]]], $updateChat['requestBody'] ?? null);
        $chatInput = $document['components']['schemas']['ChatInput'] ?? null;
        $this->assertIsArray($chatInput);
        $this->assertSame(['title', 'pinned'], $chatInput['required'] ?? null);
        $this->assertIsArray($chatInput['properties'] ?? null);
        $this->assertIsArray($chatInput['properties']['title'] ?? null);
        $this->assertSame('string', $chatInput['properties']['title']['type'] ?? null);
        $this->assertSame(255, $chatInput['properties']['title']['maxLength'] ?? null);
        $this->assertIsArray($chatInput['properties']['pinned'] ?? null);
        $this->assertSame('boolean', $chatInput['properties']['pinned']['type'] ?? null);
    }

    public function testSwaggerUiIsPublic(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/doc');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('#swagger-ui');
    }

    #[DataProvider('paths')]
    public function testOnlyTheDocRoutesArePublic(string $path, string $role): void
    {
        // A request to an unknown path stops at the router, before the access control: read the rules instead.
        [$roles] = self::getContainer()->get('security.access_map')->getPatterns(Request::create($path));

        $this->assertSame([$role], $roles);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function paths(): iterable
    {
        yield 'Swagger UI' => ['/api/v1/doc', AuthenticatedVoter::PUBLIC_ACCESS];
        yield 'OpenAPI document' => ['/api/v1/doc.json', AuthenticatedVoter::PUBLIC_ACCESS];
        yield 'route starting with doc' => ['/api/v1/documents', 'ROLE_USER'];
        yield 'route under doc' => ['/api/v1/doc/export', 'ROLE_USER'];
    }
}
