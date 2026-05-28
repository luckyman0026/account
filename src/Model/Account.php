<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Model;

final class Account
{
    /** @var list<Transaction> */
    private array $transactions = [];

    private int $balancePence = 0;

    private float $accruedInterestPence = 0.0;

    public function __construct(
        public readonly string $userId,
        public readonly float $annualInterestRatePercent,
        public readonly \DateTimeImmutable $openedAt,
        private \DateTimeImmutable $nextInterestAt,
    ) {
    }

    public function balancePence(): int
    {
        return $this->balancePence;
    }

    public function nextInterestAt(): \DateTimeImmutable
    {
        return $this->nextInterestAt;
    }

    public function accruedInterestPence(): float
    {
        return $this->accruedInterestPence;
    }

    public function deposit(int $amountPence, \DateTimeImmutable $at): void
    {
        $this->balancePence += $amountPence;
        $this->transactions[] = new Transaction(TransactionType::Deposit, $amountPence, $at);
    }

    /**
     * @return list<Transaction>
     */
    public function transactions(): array
    {
        return [...$this->transactions];
    }

    public function recordInterestCycle(
        int $payoutPence,
        float $remainingAccruedPence,
        \DateTimeImmutable $cycleAt,
    ): void {
        if ($payoutPence >= 1) {
            $this->balancePence += $payoutPence;
            $this->transactions[] = new Transaction(TransactionType::Interest, $payoutPence, $cycleAt);
        }

        $this->accruedInterestPence = $remainingAccruedPence;
        $this->nextInterestAt = $cycleAt->modify('+3 days');
    }
}
