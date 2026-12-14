<?php

declare(strict_types=1);

namespace App\Documentation\Presentation\Console\Input;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Validator\Constraints as Assert;

final class DocumentationEvaluationInput
{
    #[Argument('YAML file listing each question with the pages expected to answer it, none for a question the documentation does not cover')]
    #[Assert\File]
    public string $file;

    #[Argument('Symfony version of the index to search, the latest indexed one when left out')]
    #[Assert\Regex('/^\d+\.\d+$/D')]
    public ?string $version = null;

    #[Option('Number of chunks to search for the expected page')]
    #[Assert\Range(min: 5, max: 20)]
    public int $limit = 10;

    #[Option('Distance above which a chunk would be dropped, to see what a threshold keeps')]
    #[Assert\Range(min: 0, max: 2)]
    public ?float $maxDistance = null;
}
