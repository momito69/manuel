<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Presentation\Console\Command;

use App\Documentation\Domain\Model\DocumentationChunk;
use App\Documentation\Infrastructure\Searcher\PgVectorDocumentationSearcher;
use App\Tests\Documentation\Fake\FakeDocumentationSearcher;
use PHPUnit\Framework\Attributes\TestWith;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\ApplicationTester;

final class DocumentationEvaluateCommandTest extends KernelTestCase
{
    private const string FIXTURES = __DIR__.'/../../../Fixture/evaluation/';

    private FakeDocumentationSearcher $searcher;
    private ApplicationTester $tester;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();

        $this->searcher = new FakeDocumentationSearcher([
            new DocumentationChunk('8.1', 'index.rst', 'Symfony', 'Intro', 'Welcome', 'https://symfony.com/doc/8.1/index.html', 0.3),
            new DocumentationChunk('8.1', 'routing.rst', 'Routing', 'Creating Routes', 'Use the #[Route] attribute.', 'https://symfony.com/doc/8.1/routing.html', 0.42),
        ]);
        self::getContainer()->set(PgVectorDocumentationSearcher::class, $this->searcher);

        $application = new Application($kernel);
        $application->setAutoExit(false);
        $this->tester = new ApplicationTester($application);
    }

    public function testReportsTheRankAndDistanceOfTheExpectedPage(): void
    {
        $status = $this->tester->run(['command' => 'app:documentation:evaluate', 'file' => self::FIXTURES.'questions.yaml']);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertStringContainsString('Question Expected page Rank Distance Closest', $this->display());
        $this->assertStringContainsString('How to declare a route? routing.rst 2 0.420 0.300', $this->display());
        $this->assertStringContainsString('How to bake a cake? - - - 0.300', $this->display());
        $this->assertStringContainsString('Searched the Symfony 8.2 documentation.', $this->display());
        $this->assertStringContainsString('Expected page in the top 5: 2/2, in the top 10: 2/2.', $this->display());
        $this->assertStringContainsString('Farthest expected page found in the top 5: 0.420.', $this->display());
        $this->assertStringContainsString('Closest chunk to a question the documentation does not cover: 0.300.', $this->display());
        $this->assertStringNotContainsString('Up to', $this->display());
        $this->assertSame('8.2', $this->searcher->lastVersion);
        $this->assertSame(10, $this->searcher->lastLimit);
        $this->assertNull($this->searcher->lastMaxDistance);
    }

    public function testEvaluatesASingleQuestion(): void
    {
        $status = $this->tester->run(['command' => 'app:documentation:evaluate', 'file' => self::FIXTURES.'one-question.yaml']);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertSame('How to declare a route?', $this->searcher->lastQuery);
    }

    public function testFailsWithoutSearchingWhenTheIndexIsEmpty(): void
    {
        $this->searcher->versions = [];

        $status = $this->tester->run(['command' => 'app:documentation:evaluate', 'file' => self::FIXTURES.'questions.yaml']);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString('The documentation index is empty.', $this->display());
        $this->assertNull($this->searcher->lastQuery);
    }

    public function testShowsWhatAThresholdWouldKeep(): void
    {
        $this->tester->run(['command' => 'app:documentation:evaluate', 'file' => self::FIXTURES.'questions.yaml', 'version' => '7.4', '--limit' => '5', '--max-distance' => '0.35']);

        $this->assertStringContainsString('Up to 0.350: expected page kept for 0/2, no chunk for 0/1 uncovered questions.', $this->display());
        $this->assertStringContainsString('Searched the Symfony 7.4 documentation.', $this->display());
        $this->assertSame('7.4', $this->searcher->lastVersion);
        $this->assertSame(5, $this->searcher->lastLimit);
    }

    #[TestWith(['not-a-list.yaml', 'is not a list of questions'])]
    #[TestWith(['keyed.yaml', 'keyed.yaml: This value should be of type list.'])]
    #[TestWith(['empty.yaml', 'empty.yaml: This collection should contain 1 element or more.'])]
    #[TestWith(['malformed.yaml', 'Malformed inline YAML string'])]
    #[TestWith(['blank-question.yaml', '[0].question: This value should not be blank.'])]
    #[TestWith(['non-string-page.yaml', 'must be one of "string" ("int" given)'])]
    #[TestWith(['blank-page.yaml', '[0].pages[0]: This value should not be blank.'])]
    #[TestWith(['missing.yaml', 'file: The file could not be found.'])]
    public function testRejectsAnInvalidFileOfQuestions(string $file, string $error): void
    {
        $status = $this->tester->run(['command' => 'app:documentation:evaluate', 'file' => self::FIXTURES.$file]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString($error, $this->display());
        $this->assertNull($this->searcher->lastQuery);
    }

    /**
     * @param array<string, string> $arguments
     */
    #[TestWith([['--limit' => '4'], '--limit: This value should be between 5 and 20.'])]
    #[TestWith([['--max-distance' => '-1'], '--max-distance: This value should be between 0 and 2.'])]
    #[TestWith([['version' => 'latest'], 'version: This value is not valid.'])]
    public function testRejectsInvalidArguments(array $arguments, string $error): void
    {
        $status = $this->tester->run(['command' => 'app:documentation:evaluate', 'file' => self::FIXTURES.'questions.yaml', ...$arguments]);

        $this->assertSame(Command::FAILURE, $status);
        $this->assertStringContainsString($error, $this->display());
        $this->assertNull($this->searcher->lastQuery);
    }

    private function display(): string
    {
        return (string) preg_replace('/\s+/', ' ', $this->tester->getDisplay());
    }
}
