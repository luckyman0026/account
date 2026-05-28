<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Repository;

use Chip\InterestAccount\Model\Account;

interface AccountRepositoryInterface
{
    public function save(Account $account): void;

    public function findByUserId(string $userId): ?Account;

    public function hasActiveAccount(string $userId): bool;
}
