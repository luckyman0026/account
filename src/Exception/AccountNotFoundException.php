<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Exception;

final class AccountNotFoundException extends InterestAccountException
{
    public static function forUser(string $userId): self
    {
        return new self(sprintf('No active interest account found for user "%s".', $userId));
    }
}
