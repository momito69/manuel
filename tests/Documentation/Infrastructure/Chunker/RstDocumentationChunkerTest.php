<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Infrastructure\Chunker;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Infrastructure\Chunker\RstDocumentationChunker;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

final class RstDocumentationChunkerTest extends TestCase
{
    private const string DOCS = __DIR__.'/../../Fixture/docs';

    /** @var DocumentationChunk[] */
    private array $chunks;

    protected function setUp(): void
    {
        $this->chunks = [...new RstDocumentationChunker()->chunk(self::DOCS, '8.1')];
    }

    public function testSplitsEveryPageIntoSectionsInPathOrder(): void
    {
        $this->assertSame([
            ['components/console.rst', 'The Console Component'],
            ['components/console.rst', 'Installation'],
            ['components/index.rst', 'Components'],
            ['index.rst', 'Symfony Documentation'],
            ['index.rst', 'Getting Started'],
            ['index.rst', 'Quick Tour'],
            ['reference/framework.rst', 'Framework Configuration'],
            ['reference/framework.rst', 'Mapping the Request Payload with ``#[MapRequestPayload]``'],
            ['reference/framework.rst', 'csrf_protection'],
            ['reference/framework.rst', 'enabled'],
            ['reference/framework.rst', 'session'],
            ['reference/framework.rst', 'enabled'],
            ['reference/framework.rst', '``->``'],
            ['reference/framework.rst', 'Every Option'],
            ['reference/framework.rst', 'Every Option'],
            ['reference/framework.rst', 'Framework Configuration'],
            ['reference/framework.rst', '``=>``'],
        ], array_map(static fn (DocumentationChunk $c): array => [$c->path, $c->sectionTitle], $this->chunks));
    }

    public function testSectionsCarryTheirPageTitleAndVersion(): void
    {
        foreach ($this->chunks as $chunk) {
            $this->assertSame('8.1', $chunk->version);
        }
        $this->assertSame('Symfony Documentation', $this->chunks[5]->pageTitle);
        $this->assertSame('The Console Component', $this->chunks[1]->pageTitle);
    }

    public function testTheFirstSectionOfAPagePointsToThePage(): void
    {
        $this->assertSame('https://symfony.com/doc/8.1/index.html', $this->chunks[3]->url);
        $this->assertSame('https://symfony.com/doc/8.1/components/console.html', $this->chunks[0]->url);
    }

    public function testOtherSectionsPointToTheAnchorOfTheirHeading(): void
    {
        $this->assertSame('https://symfony.com/doc/8.1/components/console.html#installation', $this->chunks[1]->url);
        $this->assertSame('https://symfony.com/doc/8.1/index.html#quick-tour', $this->chunks[5]->url);
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html#mapping-the-request-payload-with-maprequestpayload', $this->chunks[7]->url);
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html#csrf-protection', $this->chunks[8]->url);
    }

    public function testARepeatedHeadingGetsTheSuffixOfItsOccurrence(): void
    {
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html#enabled', $this->chunks[9]->url);
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html#enabled-1', $this->chunks[11]->url);
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html#framework-configuration-1', $this->chunks[15]->url);
    }

    public function testAHeadingWithoutLettersOrDigitsPointsToThePage(): void
    {
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html', $this->chunks[12]->url);
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html', $this->chunks[16]->url);
    }

    public function testThePartsOfASplitSectionShareItsAddress(): void
    {
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html#every-option', $this->chunks[13]->url);
        $this->assertSame('https://symfony.com/doc/8.1/reference/framework.html#every-option', $this->chunks[14]->url);
    }

    public function testContentHoldsTheSectionBody(): void
    {
        $this->assertStringContainsString('composer require symfony/console', $this->chunks[1]->content);
        $this->assertStringContainsString("secret: '%env(APP_SECRET)%'", $this->chunks[4]->content);
        $this->assertStringNotContainsString('Quick Tour', $this->chunks[4]->content);
    }

    #[TestWith(['/index.rst'], 'file')]
    #[TestWith(['/missing'], 'missing path')]
    public function testRejectsAPathThatIsNotADirectory(string $path): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains(\sprintf('"%s" is not a directory.', self::DOCS.$path));

        new RstDocumentationChunker()->chunk(self::DOCS.$path, '8.1')->current();
    }
}
