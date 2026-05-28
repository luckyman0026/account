<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Model;

enum TransactionType: string
{
    case Deposit = 'deposit';
    case Interest = 'interest';
}
