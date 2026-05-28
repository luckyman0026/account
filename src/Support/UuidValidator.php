<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Support;

final class UuidValidator
{
    private const UUID_V4_PATTERN = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';

    public static function isValidV4(string $value): bool
    {
        return preg_match(self::UUID_V4_PATTERN, $value) === 1;
    }
}
