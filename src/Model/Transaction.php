<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Model;

final readonly class Transaction
{
    public function __construct(
        public TransactionType $type,
        public int $amountPence,
        public \DateTimeImmutable $occurredAt,
    ) {
    }
}
