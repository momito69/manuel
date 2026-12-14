<?php

declare(strict_types=1);

namespace App\Documentation\Domain\Enum;

enum SearchScope: string
{
    case Precise = 'precise';
    case Broad = 'broad';

    public function limit(): int
    {
        return match ($this) {
            self::Precise => 5,
            self::Broad => 15,
        };
    }
}
