<?php

declare(strict_types=1);

namespace Chip\InterestAccount;

use Chip\InterestAccount\Model\Transaction;

interface InterestAccountLibraryInterface
{
    public function openAccount(string $userId, ?\DateTimeImmutable $openedAt = null): void;

    public function deposit(string $userId, int $amountPence, ?\DateTimeImmutable $at = null): void;

    public function calculateInterest(string $userId, ?\DateTimeImmutable $asOf = null): void;

    /**
     * @return list<Transaction>
     */
    public function listStatement(string $userId): array;
}
