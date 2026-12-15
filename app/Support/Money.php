<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    public static function format(int|float|string|null $value): string
    {
        return '$'.number_format((float) $value, 0, ',', '.');
    }
}
