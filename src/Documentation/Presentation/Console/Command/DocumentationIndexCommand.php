<?php

declare(strict_types=1);

namespace App\Documentation\Presentation\Console\Command;

use App\Documentation\Application\Command\IndexDocumentationCommand;
use App\Documentation\Presentation\Console\Input\DocumentationInput;
use App\Shared\Application\Port\CommandBusInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\MapInput;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand('app:documentation:index', 'Download a Symfony documentation version and rebuild its index')]
final readonly class DocumentationIndexCommand
{
    public function __construct(
        private CommandBusInterface $commandBus,
    ) {
    }

    public function __invoke(SymfonyStyle $io, #[MapInput] DocumentationInput $input): int
    {
        $count = $this->commandBus->command(new IndexDocumentationCommand($input->version));

        $io->success(\sprintf('%d chunks indexed for Symfony %s.', $count, $input->version));

        return Command::SUCCESS;
    }
}
