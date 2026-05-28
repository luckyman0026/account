<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Exception;

final class StatsApiException extends InterestAccountException
{
    public static function requestFailed(string $userId, string $reason): self
    {
        return new self(sprintf('Stats API request failed for user "%s": %s', $userId, $reason));
    }
}
