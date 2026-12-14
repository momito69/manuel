<?php

declare(strict_types=1);

namespace App\Tests\Documentation;

use Symfony\Component\Validator\ConstraintViolationInterface;
use Symfony\Component\Validator\Validation;

final class AttributeValidator
{
    /**
     * @return string[]
     */
    public static function violatedProperties(object $value): array
    {
        // The container's validator reads the constraints cached in var/cache, which a mutant of an attribute never reaches
        $violations = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator()->validate($value);

        return array_map(
            static fn (ConstraintViolationInterface $violation): string => $violation->getPropertyPath(),
            iterator_to_array($violations, false),
        );
    }
}
