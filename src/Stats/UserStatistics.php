<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Stats;

final readonly class UserStatistics
{
    public function __construct(
        public string $id,
        public ?int $monthlyIncomePence,
    ) {
    }
}
