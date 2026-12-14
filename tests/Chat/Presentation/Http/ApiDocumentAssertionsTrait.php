<?php

declare(strict_types=1);

namespace App\Tests\Chat\Presentation\Http;

use Nelmio\ApiDocBundle\Render\RenderOpenApi;
use Osteel\OpenApi\Testing\Exceptions\ValidationException;
use Osteel\OpenApi\Testing\ValidatorBuilder;
use Osteel\OpenApi\Testing\ValidatorInterface;
use Symfony\Component\HttpFoundation\Request;

trait ApiDocumentAssertionsTrait
{
    private static ?ValidatorInterface $apiDocument = null;

    public static function assertResponseMatchesTheApiDocument(?string $path = null): void
    {
        $client = self::getClient();
        self::assertNotNull($client);
        $request = $client->getRequest();
        self::assertInstanceOf(Request::class, $request);

        if (null === $path) {
            $route = $request->attributes->get('_route');
            self::assertIsString($route, 'No route matched the request: pass the documented path.');
            $path = static::getContainer()->get('router')->getRouteCollection()->get($route)?->getPath();
            self::assertIsString($path);
        }

        try {
            self::assertTrue(self::apiDocument()->validate($client->getResponse(), $path, $request->getMethod()));
        } catch (ValidationException $exception) {
            self::fail(\sprintf('The response to %s %s does not match the API document: %s', $request->getMethod(), $path, $exception->getMessage()));
        }
    }

    private static function apiDocument(): ValidatorInterface
    {
        self::$apiDocument ??= ValidatorBuilder::fromJsonString(static::getContainer()->get('nelmio_api_doc.render_docs')->render(RenderOpenApi::JSON, 'default'))->getValidator();

        return self::$apiDocument;
    }
}
