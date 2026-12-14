<?php

declare(strict_types=1);

namespace App\Tests\Documentation\Presentation\Console\Input;

use App\Documentation\Presentation\Console\Input\ReferenceQuestionInput;
use App\Tests\Documentation\AttributeValidator;
use PHPUnit\Framework\TestCase;

final class ReferenceQuestionInputTest extends TestCase
{
    public function testAcceptsAQuestionOfTheMaximumLength(): void
    {
        $this->assertSame([], AttributeValidator::violatedProperties(new ReferenceQuestionInput(str_repeat('a', 1000))));
    }

    public function testRejectsALongerQuestion(): void
    {
        $this->assertSame(['question'], AttributeValidator::violatedProperties(new ReferenceQuestionInput(str_repeat('a', 1001))));
    }
}
