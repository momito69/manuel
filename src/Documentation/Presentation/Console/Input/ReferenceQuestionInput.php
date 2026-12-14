<?php

declare(strict_types=1);

namespace App\Documentation\Presentation\Console\Input;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ReferenceQuestionInput
{
    /**
     * @param string[] $pages
     */
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 1000)]
        public string $question,
        #[Assert\All([new Assert\NotBlank()])]
        public array $pages = [],
    ) {
    }
}
