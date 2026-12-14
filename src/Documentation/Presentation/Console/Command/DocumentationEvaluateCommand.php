<?php

declare(strict_types=1);

namespace App\Documentation\Presentation\Console\Command;

use App\Documentation\Application\Query\EvaluateDocumentationSearchQuery;
use App\Documentation\Application\Query\ListDocumentationVersionsQuery;
use App\Documentation\Domain\Model\DocumentationSearchEvaluation;
use App\Documentation\Domain\Model\ReferenceQuestion;
use App\Documentation\Domain\Model\ReferenceQuestionResult;
use App\Documentation\Presentation\Console\Input\DocumentationEvaluationInput;
use App\Documentation\Presentation\Console\Input\ReferenceQuestionInput;
use App\Shared\Application\Port\QueryBusInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\MapInput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand('app:documentation:evaluate', 'Measure how high the documentation search ranks the expected page of each question')]
final readonly class DocumentationEvaluateCommand
{
    public function __construct(
        private QueryBusInterface $queryBus,
        private SerializerInterface $serializer,
        private ValidatorInterface $validator,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[MapInput] DocumentationEvaluationInput $input): int
    {
        try {
            $questions = $this->serializer->deserialize((string) file_get_contents($input->file), ReferenceQuestionInput::class.'[]', 'yaml');
        } catch (ExceptionInterface $e) {
            $io->error(\sprintf('"%s" is not a list of questions: %s', $input->file, $e->getMessage()));

            return Command::FAILURE;
        }

        $violations = $this->validator->validate($questions, [new Assert\Type('list'), new Assert\Count(min: 1), new Assert\Valid()]);
        if (\count($violations) > 0) {
            $io->error(array_map(static fn (ConstraintViolationInterface $violation): string => \sprintf('%s: %s', $violation->getPropertyPath() ?: $input->file, $violation->getMessage()), iterator_to_array($violations)));

            return Command::FAILURE;
        }

        $version = $input->version ?? $this->queryBus->query(new ListDocumentationVersionsQuery())->latest();
        if (null === $version) {
            $io->error('The documentation index is empty.');

            return Command::FAILURE;
        }

        $evaluation = $this->queryBus->query(new EvaluateDocumentationSearchQuery(
            array_map(static fn (ReferenceQuestionInput $question): ReferenceQuestion => new ReferenceQuestion($question->question, $question->pages), $questions),
            $version,
            $input->limit,
            $input->maxDistance,
        ));

        $io->table(['Question', 'Expected page', 'Rank', 'Distance', 'Closest'], array_map(fn (ReferenceQuestionResult $result): array => $result->question->isCovered()
            ? [$result->question->question, implode(', ', $result->question->pages), $result->rank ?? '-', $this->format($result->distance), $this->format($result->closest)]
            : [$result->question->question, '-', '-', '-', $this->format($result->closest)], $evaluation->results));
        $io->listing([\sprintf('Searched the Symfony %s documentation.', $version), ...$this->summary($evaluation)]);

        return Command::SUCCESS;
    }

    /**
     * @return string[]
     */
    private function summary(DocumentationSearchEvaluation $evaluation): array
    {
        $summary = [\sprintf('Expected page in the top %d: %d/%d, in the top %d: %d/%d.', DocumentationSearchEvaluation::TOP, $evaluation->foundInTop(), $evaluation->covered(), $evaluation->limit, $evaluation->foundInLimit(), $evaluation->covered())];
        if (null !== $farthest = $evaluation->farthestFound()) {
            $summary[] = \sprintf('Farthest expected page found in the top %d: %s.', DocumentationSearchEvaluation::TOP, $this->format($farthest));
        }
        if (null !== $closest = $evaluation->closestUncovered()) {
            $summary[] = \sprintf('Closest chunk to a question the documentation does not cover: %s.', $this->format($closest));
        }
        if (null !== $evaluation->maxDistance) {
            $summary[] = \sprintf('Up to %s: expected page kept for %d/%d, no chunk for %d/%d uncovered questions.', $this->format($evaluation->maxDistance), $evaluation->kept(), $evaluation->covered(), $evaluation->silent(), $evaluation->uncovered());
        }

        return $summary;
    }

    private function format(?float $distance): string
    {
        return null === $distance ? '-' : \sprintf('%.3f', $distance);
    }
}
