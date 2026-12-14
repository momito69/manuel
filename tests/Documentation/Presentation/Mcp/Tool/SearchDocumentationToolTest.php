<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Presentation\Mcp\Tool;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Infrastructure\Searcher\PgVectorDocumentationSearcher;
use App\Documentation\Presentation\Mcp\Tool\SearchDocumentationTool;
use App\Tests\Documentation\Fake\FakeDocumentationSearcher;
use Mcp\Capability\Discovery\DocBlockParser;
use Mcp\Capability\Discovery\SchemaGenerator;
use Mcp\Server\Transport\InMemoryTransport;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SearchDocumentationToolTest extends KernelTestCase
{
    private FakeDocumentationSearcher $searcher;

    protected function setUp(): void
    {
        self::bootKernel();

        $this->searcher = new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'routing.rst', 'Routing', 'Creating Routes', 'Use the #[Route] attribute.', 'https://symfony.com/doc/8.1/routing.html#creating-routes', 0.2134),
            new DocumentationChunk('8.1', 'controller.rst', 'Controller', 'Redirecting', 'Call redirectToRoute().', 'https://symfony.com/doc/8.1/controller.html#redirecting'),
        ], ['8.2', '8.1']);
    }

    public function testListsTheToolWithItsInputSchema(): void
    {
        $response = $this->call('tools/list');

        $this->assertEquals(['result' => ['tools' => [[
            'name' => 'search_documentation',
            'inputSchema' => $this->withoutDescriptions($this->inputSchema()),
            'annotations' => ['readOnlyHint' => true, 'openWorldHint' => false],
        ]]]], $this->withoutDescriptions($response));
    }

    public function testDescribesItsArgumentsInTheInputSchema(): void
    {
        $this->assertEquals([
            'type' => 'object',
            'properties' => [
                'question' => ['type' => 'string', 'minLength' => 1, 'maxLength' => 1000],
                'version' => ['type' => ['null', 'string', 'number'], 'pattern' => '^\d+\.\d+$', 'default' => null],
                'component' => ['type' => ['null', 'string'], 'default' => null, 'pattern' => '^[a-z][a-z0-9_]*$'],
                'scope' => ['type' => ['string', 'null'], 'default' => null, 'enum' => ['precise', 'broad', null]],
            ],
            'required' => ['question'],
        ], $this->withoutDescriptions($this->inputSchema()));
    }

    public function testReturnsTheChunksOfTheLatestVersion(): void
    {
        $this->assertEquals(['result' => [
            'content' => [['type' => 'text', 'text' => <<<'TEXT'
                ## Routing > Creating Routes
                URL: https://symfony.com/doc/8.1/routing.html#creating-routes
                Distance: 0.213

                Use the #[Route] attribute.

                ---

                ## Controller > Redirecting
                URL: https://symfony.com/doc/8.1/controller.html#redirecting

                Call redirectToRoute().
                TEXT]],
            'isError' => false,
        ]], $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'How to declare a route?']]));
        $this->assertSame('How to declare a route?', $this->searcher->lastQuery);
        $this->assertSame('8.2', $this->searcher->lastVersion);
        $this->assertSame(self::getContainer()->getParameter('app.documentation.max_distance'), $this->searcher->lastMaxDistance);
        $this->assertNull($this->searcher->lastComponent);
    }

    public function testDropsTheChunksFarFromTheClosestOne(): void
    {
        $this->searcher = new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'routing.rst', 'Routing', 'Creating Routes', 'Use the #[Route] attribute.', 'https://symfony.com/doc/8.1/routing.html#creating-routes', 0.2),
            new DocumentationChunk('8.1', 'cache.rst', 'Cache', 'Pools', 'Use a pool.', 'https://symfony.com/doc/8.1/cache.html#pools', 0.34),
        ]);

        $response = json_encode($this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'routes']]), \JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('Creating Routes', $response);
        $this->assertStringNotContainsString('Pools', $response);
    }

    public function testSearchesTheRequestedVersion(): void
    {
        $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'routes', 'version' => '8.1']]);

        $this->assertSame('8.1', $this->searcher->lastVersion);
    }

    #[TestWith([8.1, '8.1'])]
    #[TestWith([8, '8.0'])]
    public function testSearchesTheVersionGivenAsANumber(float|int $version, string $searched): void
    {
        $this->searcher = new FakeDocumentationSearcher([], ['8.1', '8.0']);

        $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'routes', 'version' => $version]]);

        $this->assertSame($searched, $this->searcher->lastVersion);
    }

    public function testSaysSoWhenTheVersionGivenAsANumberIsNotIndexed(): void
    {
        $response = json_encode($this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'routes', 'version' => 7.2]]), \JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('Symfony 7.2 is not indexed.', $response);
        $this->assertNull($this->searcher->lastQuery);
    }

    public function testSearchesTheLatestVersionWhenTheVersionIsNull(): void
    {
        $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'routes', 'version' => null]]);

        $this->assertSame('8.2', $this->searcher->lastVersion);
    }

    /**
     * @param array<string, string|null> $arguments
     */
    #[TestWith([[], 5], 'no scope')]
    #[TestWith([['scope' => null], 5], 'null scope')]
    #[TestWith([['scope' => 'precise'], 5], 'precise')]
    #[TestWith([['scope' => 'broad'], 15], 'broad')]
    public function testSearchesAsManyChunksAsTheScopeAllows(array $arguments, int $limit): void
    {
        $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'service attributes', ...$arguments]]);

        $this->assertSame($limit, $this->searcher->lastLimit);
    }

    public function testSearchesTheRequestedComponent(): void
    {
        $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'transports', 'component' => 'messenger']]);

        $this->assertSame('messenger', $this->searcher->lastComponent);
    }

    public function testSuggestsSearchingWithoutTheComponentWhenNothingMatches(): void
    {
        $this->searcher = new FakeDocumentationSearcher([]);

        $this->assertEquals(['result' => [
            'content' => [['type' => 'text', 'text' => 'No chunk of the "messenger" pages of the Symfony 8.2 documentation matches this question. Search again without the component, which may be named differently in the documentation.']],
            'isError' => false,
        ]], $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'transports', 'component' => 'messenger']]));
    }

    public function testSaysSoWhenNothingMatches(): void
    {
        $this->searcher = new FakeDocumentationSearcher([], ['8.2', '8.1']);

        $this->assertEquals(['result' => [
            'content' => [['type' => 'text', 'text' => 'No chunk of the Symfony 8.1 documentation matches this question. If the question was badly worded, search once more with other keywords in English; otherwise say that the documentation does not cover it instead of answering from memory.']],
            'isError' => false,
        ]], $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'How to bake a cake?', 'version' => '8.1']]));
    }

    public function testNamesTheLatestVersionWhenNothingMatches(): void
    {
        $this->searcher = new FakeDocumentationSearcher([]);

        $response = json_encode($this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'How to bake a cake?']]), \JSON_THROW_ON_ERROR);

        $this->assertStringContainsString('of the Symfony 8.2 documentation matches this question', $response);
    }

    public function testSaysSoWithoutSearchingWhenTheIndexIsEmpty(): void
    {
        $this->searcher = new FakeDocumentationSearcher([], []);

        $this->assertEquals(['result' => [
            'content' => [['type' => 'text', 'text' => 'The documentation index is empty.']],
            'isError' => false,
        ]], $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'How to declare a route?']]));
        $this->assertNull($this->searcher->lastQuery);
    }

    public function testSaysSoWithoutSearchingWhenTheVersionIsNotIndexed(): void
    {
        $this->assertEquals(['result' => [
            'content' => [['type' => 'text', 'text' => 'Symfony 7.4 is not indexed. Indexed versions: 8.2, 8.1. Do not search it again: find the answer about Symfony 7.4 by your own means, and say that it does not come from the indexed documentation.']],
            'isError' => false,
        ]], $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'How to declare a route?', 'version' => '7.4']]));
        $this->assertNull($this->searcher->lastQuery);
    }

    public function testSaysSoWithoutSearchingWhenTheIndexIsEmptyAndAVersionIsNamed(): void
    {
        $this->searcher = new FakeDocumentationSearcher([], []);

        $this->assertEquals(['result' => [
            'content' => [['type' => 'text', 'text' => 'The documentation index is empty.']],
            'isError' => false,
        ]], $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => ['question' => 'How to declare a route?', 'version' => '8.1']]));
        $this->assertNull($this->searcher->lastQuery);
    }

    /**
     * @param array<string, string|int> $arguments
     */
    #[TestWith([['version' => '8.1']], 'missing question')]
    #[TestWith([['question' => '']], 'blank question')]
    #[TestWith([['question' => 'routes', 'version' => 'latest']], 'invalid version')]
    #[TestWith([['question' => 'routes', 'version' => '8']], 'major only')]
    #[TestWith([['question' => 'routes', 'component' => 'Messenger']], 'invalid component')]
    #[TestWith([['question' => 'routes', 'component' => '../security']], 'path as component')]
    #[TestWith([['question' => 'routes', 'scope' => 'wide']], 'unknown scope')]
    #[TestWith([['question' => 'routes', 'scope' => 15]], 'number as scope')]
    public function testRejectsInvalidArguments(array $arguments): void
    {
        $response = $this->call('tools/call', ['name' => 'search_documentation', 'arguments' => $arguments]);

        $this->assertArrayNotHasKey('result', $response);
        $this->assertIsArray($response['error'] ?? null);
        $this->assertSame(-32602, $response['error']['code'] ?? null);
        $this->assertNull($this->searcher->lastQuery);
    }

    /**
     * @return array<mixed>
     */
    private function inputSchema(): array
    {
        // Read from the attributes at runtime: the server serves the schema compiled into the container, which a mutant of an attribute never reaches
        $schema = json_decode(json_encode(new SchemaGenerator(new DocBlockParser())->generate(new \ReflectionMethod(SearchDocumentationTool::class, '__invoke')), \JSON_THROW_ON_ERROR), true, flags: \JSON_THROW_ON_ERROR);
        $this->assertIsArray($schema);

        return $schema;
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function withoutDescriptions(array $data): array
    {
        if (\array_key_exists('description', $data)) {
            $this->assertIsString($data['description']);
            $this->assertNotSame('', $data['description']);
            unset($data['description']);
        }

        return array_map(fn (mixed $value): mixed => \is_array($value) ? $this->withoutDescriptions($value) : $value, $data);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<mixed>
     */
    private function call(string $method, array $params = []): array
    {
        $messages = [
            json_encode(['jsonrpc' => '2.0', 'id' => 1, 'method' => 'initialize', 'params' => ['protocolVersion' => '2025-11-25', 'capabilities' => [], 'clientInfo' => ['name' => 'test', 'version' => '1.0']]], \JSON_THROW_ON_ERROR),
            json_encode(['jsonrpc' => '2.0', 'method' => 'notifications/initialized'], \JSON_THROW_ON_ERROR),
            json_encode(['jsonrpc' => '2.0', 'id' => 2, 'method' => $method, 'params' => (object) $params], \JSON_THROW_ON_ERROR),
        ];
        $transport = new class($messages) extends InMemoryTransport {
            /** @var string[] */
            public array $sent = [];

            public function send(string $data, array $context): void
            {
                $this->sent[] = $data;
                parent::send($data, $context);
            }
        };

        self::getContainer()->set(PgVectorDocumentationSearcher::class, $this->searcher);
        self::getContainer()->get('mcp.server.manuel')->run($transport);

        foreach ($transport->sent as $data) {
            $response = json_decode($data, true, flags: \JSON_THROW_ON_ERROR);
            $this->assertIsArray($response);
            if (2 === ($response['id'] ?? null)) {
                unset($response['jsonrpc'], $response['id']);

                return $response;
            }
        }

        self::fail(\sprintf('The server sent no response to "%s".', $method));
    }
}
