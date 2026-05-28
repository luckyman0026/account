<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Service;

use Chip\InterestAccount\Model\Account;

final class InterestCalculator
{
    private const INTEREST_PERIOD_DAYS = 3;
    private const DAYS_PER_YEAR = 365;
    private const MINIMUM_PAYOUT_PENCE = 1;

    public function __construct(
        private readonly int $interestPeriodDays = self::INTEREST_PERIOD_DAYS,
    ) {
    }

    public function isDue(Account $account, \DateTimeImmutable $asOf): bool
    {
        return $asOf >= $account->nextInterestAt();
    }

    /**
     * @return array{payoutPence: int, remainingAccruedPence: float}
     */
    public function calculate(Account $account): array
    {
        $periodInterest = $this->interestForPeriod(
            $account->balancePence(),
            $account->annualInterestRatePercent,
        );

        $totalAccrued = $periodInterest + $account->accruedInterestPence();

        if ($totalAccrued < self::MINIMUM_PAYOUT_PENCE) {
            return [
                'payoutPence' => 0,
                'remainingAccruedPence' => $totalAccrued,
            ];
        }

        $payoutPence = (int) floor($totalAccrued);

        return [
            'payoutPence' => $payoutPence,
            'remainingAccruedPence' => $totalAccrued - $payoutPence,
        ];
    }

    public function interestForPeriod(int $balancePence, float $annualRatePercent): float
    {
        if ($balancePence === 0) {
            return 0.0;
        }

        return $balancePence * ($annualRatePercent / 100) * ($this->interestPeriodDays / self::DAYS_PER_YEAR);
    }
}
