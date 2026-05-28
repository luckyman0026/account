<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Exception;

final class InvalidDepositException extends InterestAccountException
{
    public static function nonPositiveAmount(): self
    {
        return new self('Deposit amount must be a positive integer (pence).');
    }
}
