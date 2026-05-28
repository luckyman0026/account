<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Exception;

final class AccountAlreadyExistsException extends InterestAccountException
{
    public static function forUser(string $userId): self
    {
        return new self(sprintf('User "%s" already has an active interest account.', $userId));
    }
}
