<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Tests\Stats;

use Chip\InterestAccount\Stats\StatsApiClientInterface;
use Chip\InterestAccount\Stats\UserStatistics;

final class FakeStatsApiClient implements StatsApiClientInterface
{
    /** @var array<string, UserStatistics> */
    private array $responses = [];

    private ?\Throwable $exception = null;

    public function setResponse(string $userId, ?int $monthlyIncomePence): void
    {
        $this->responses[$userId] = new UserStatistics($userId, $monthlyIncomePence);
    }

    public function willThrow(\Throwable $exception): void
    {
        $this->exception = $exception;
    }

    public function getUserStatistics(string $userId): UserStatistics
    {
        if ($this->exception !== null) {
            throw $this->exception;
        }

        return $this->responses[$userId] ?? new UserStatistics($userId, null);
    }
}
