<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Exception;

final class InvalidUserIdException extends InterestAccountException
{
    public static function notUuidV4(string $userId): self
    {
        return new self(sprintf('User ID must be a valid UUID v4, got "%s".', $userId));
    }
}
