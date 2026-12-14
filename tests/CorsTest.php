<?php

declare(strict_types=1);

namespace App\Tests;

use App\Tests\Chat\Presentation\Http\OidcToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class CorsTest extends WebTestCase
{
    private const string WEB_CLIENT = 'http://localhost:8081';
    private const string CHAT = '/api/v1/chats/0199f3a4-6b5e-7c3d-9a1f-2b4c6d8e0f12';

    #[DataProvider('routes')]
    public function testThePreflightOfAnAllowedOriginPassesWithoutAToken(string $method, string $path): void
    {
        $client = self::createClient();

        $client->request('OPTIONS', $path, server: [
            'HTTP_ORIGIN' => self::WEB_CLIENT,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => $method,
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization, content-type',
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Access-Control-Allow-Origin', self::WEB_CLIENT);
        $headers = strtolower((string) $client->getResponse()->headers->get('Access-Control-Allow-Headers'));
        $this->assertStringContainsString('authorization', $headers);
        $this->assertStringContainsString('content-type', $headers);
        $this->assertStringContainsString($method, (string) $client->getResponse()->headers->get('Access-Control-Allow-Methods'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function routes(): iterable
    {
        yield 'list the chats' => ['GET', '/api/v1/chats'];
        yield 'send a message' => ['POST', self::CHAT.'/messages'];
        yield 'pin a chat' => ['PUT', self::CHAT];
        yield 'delete a chat' => ['DELETE', self::CHAT];
    }

    public function testAnAllowedOriginReadsTheAnswerOfASignedInCall(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);

        $client->request('GET', '/api/v1/chats', server: ['HTTP_ORIGIN' => self::WEB_CLIENT]);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Access-Control-Allow-Origin', self::WEB_CLIENT);
    }

    public function testAnAllowedOriginReadsTheRefusalOfAnAnonymousCall(): void
    {
        $client = self::createClient();

        $client->request('GET', '/api/v1/chats', server: ['HTTP_ORIGIN' => self::WEB_CLIENT]);

        $this->assertResponseStatusCodeSame(401);
        $this->assertResponseHeaderSame('Access-Control-Allow-Origin', self::WEB_CLIENT);
    }

    #[DataProvider('otherOrigins')]
    public function testThePreflightOfAnotherOriginIsNotGranted(string $origin): void
    {
        $client = self::createClient();

        $client->request('OPTIONS', '/api/v1/chats', server: [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'authorization',
        ]);

        $this->assertResponseNotHasHeader('Access-Control-Allow-Origin');
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherOrigins(): iterable
    {
        yield 'unrelated origin' => ['https://evil.example'];
        yield 'origin starting with the allowed one' => [self::WEB_CLIENT.'.evil.example'];
    }

    public function testPathsOutsideTheApiAreNotShared(): void
    {
        $client = self::createClient();

        $client->request('OPTIONS', '/', server: [
            'HTTP_ORIGIN' => self::WEB_CLIENT,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);

        $this->assertResponseNotHasHeader('Access-Control-Allow-Origin');
    }

    public function testAnotherOriginCannotReadTheAnswer(): void
    {
        $client = self::createClient(server: ['HTTP_AUTHORIZATION' => 'Bearer '.OidcToken::for('alice')]);

        $client->request('GET', '/api/v1/chats', server: ['HTTP_ORIGIN' => 'https://evil.example']);

        $this->assertResponseIsSuccessful();
        $this->assertResponseNotHasHeader('Access-Control-Allow-Origin');
    }
}
