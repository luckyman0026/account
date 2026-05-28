<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Repository;

use Chip\InterestAccount\Model\Account;

final class InMemoryAccountRepository implements AccountRepositoryInterface
{
    /** @var array<string, Account> */
    private array $accounts = [];

    public function save(Account $account): void
    {
        $this->accounts[$account->userId] = $account;
    }

    public function findByUserId(string $userId): ?Account
    {
        return $this->accounts[$userId] ?? null;
    }

    public function hasActiveAccount(string $userId): bool
    {
        return isset($this->accounts[$userId]);
    }
}
