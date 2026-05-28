<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Service;

final class InterestRateResolver
{
    private const INCOME_THRESHOLD_PENCE = 500_000;

    public function resolve(?int $monthlyIncomePence): float
    {
        if ($monthlyIncomePence === null) {
            return 0.5;
        }

        if ($monthlyIncomePence < self::INCOME_THRESHOLD_PENCE) {
            return 0.93;
        }

        return 1.02;
    }
}
