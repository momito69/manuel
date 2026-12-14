<?php

declare(strict_types=1);

namespace App\Documentation\Presentation\Console\Input;

use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Validator\Constraints as Assert;

final class DocumentationInput
{
    #[Argument('Symfony version, as the symfony-docs branch name')]
    #[Assert\Regex('/^\d+\.\d+$/D')]
    public string $version;
}
