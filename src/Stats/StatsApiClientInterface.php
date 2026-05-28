<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Stats;

interface StatsApiClientInterface
{
    public function getUserStatistics(string $userId): UserStatistics;
}
