<?php

declare(strict_types=1);

namespace Chip\InterestAccount;

use Chip\InterestAccount\Exception\AccountAlreadyExistsException;
use Chip\InterestAccount\Exception\AccountNotFoundException;
use Chip\InterestAccount\Exception\InvalidDepositException;
use Chip\InterestAccount\Exception\InvalidUserIdException;
use Chip\InterestAccount\Exception\StatsApiException;
use Chip\InterestAccount\Model\Account;
use Chip\InterestAccount\Model\Transaction;
use Chip\InterestAccount\Repository\AccountRepositoryInterface;
use Chip\InterestAccount\Service\InterestCalculator;
use Chip\InterestAccount\Service\InterestRateResolver;
use Chip\InterestAccount\Stats\StatsApiClientInterface;
use Chip\InterestAccount\Support\UuidValidator;

final class InterestAccountLibrary implements InterestAccountLibraryInterface
{
    public function __construct(
        private readonly AccountRepositoryInterface $accounts,
        private readonly StatsApiClientInterface $statsApi,
        private readonly InterestRateResolver $rateResolver = new InterestRateResolver(),
        private readonly InterestCalculator $interestCalculator = new InterestCalculator(),
    ) {
    }

    public function openAccount(string $userId, ?\DateTimeImmutable $openedAt = null): void
    {
        $this->assertValidUserId($userId);

        if ($this->accounts->hasActiveAccount($userId)) {
            throw AccountAlreadyExistsException::forUser($userId);
        }

        $openedAt ??= new \DateTimeImmutable();

        $statistics = $this->statsApi->getUserStatistics($userId);

        if ($statistics->id !== $userId) {
            throw StatsApiException::requestFailed($userId, 'response id does not match requested user');
        }

        $rate = $this->rateResolver->resolve($statistics->monthlyIncomePence);

        $account = new Account(
            $userId,
            $rate,
            $openedAt,
            $openedAt->modify('+3 days'),
        );

        $this->accounts->save($account);
    }

    public function deposit(string $userId, int $amountPence, ?\DateTimeImmutable $at = null): void
    {
        $this->assertValidUserId($userId);

        if ($amountPence <= 0) {
            throw InvalidDepositException::nonPositiveAmount();
        }

        $account = $this->requireAccount($userId);
        $at ??= new \DateTimeImmutable();

        $account->deposit($amountPence, $at);
        $this->accounts->save($account);
    }

    public function calculateInterest(string $userId, ?\DateTimeImmutable $asOf = null): void
    {
        $this->assertValidUserId($userId);

        $account = $this->requireAccount($userId);
        $asOf ??= new \DateTimeImmutable();

        while ($this->interestCalculator->isDue($account, $asOf)) {
            $cycleAt = $account->nextInterestAt();
            $result = $this->interestCalculator->calculate($account);

            $account->recordInterestCycle(
                $result['payoutPence'],
                $result['remainingAccruedPence'],
                $cycleAt,
            );
        }

        $this->accounts->save($account);
    }

    public function listStatement(string $userId): array
    {
        $this->assertValidUserId($userId);

        return $this->requireAccount($userId)->transactions();
    }

    private function requireAccount(string $userId): Account
    {
        $account = $this->accounts->findByUserId($userId);

        if ($account === null) {
            throw AccountNotFoundException::forUser($userId);
        }

        return $account;
    }

    private function assertValidUserId(string $userId): void
    {
        if (!UuidValidator::isValidV4($userId)) {
            throw InvalidUserIdException::notUuidV4($userId);
        }
    }
}
