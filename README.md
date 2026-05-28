# Interest Account Library

Plain PHP library for Chip's interest account technical test. It opens accounts, accepts deposits, calculates interest every three days, and returns account statements — all without a database.

## Requirements

- PHP 8.2+
- [Composer](https://getcomposer.org/)

## Setup

```bash
composer install
```

## Run tests

```bash
composer test
```

Readable output (test names):

```bash
vendor/bin/phpunit --testdox
```

## Usage

```php
use Chip\InterestAccount\InterestAccountLibrary;
use Chip\InterestAccount\Repository\InMemoryAccountRepository;
use Chip\InterestAccount\Stats\GuzzleStatsApiClient;
use GuzzleHttp\Client;

$library = new InterestAccountLibrary(
    new InMemoryAccountRepository(),
    new GuzzleStatsApiClient(new Client()),
);

$userId = '88224979-406e-4e32-9458-55836e4e1f95';

$library->openAccount($userId);
$library->deposit($userId, 10_000);
$library->calculateInterest($userId, new DateTimeImmutable('2026-01-04'));

$statement = $library->listStatement($userId);
```

### Public API

| Method | Description |
|--------|-------------|
| `openAccount(string $userId, ?DateTimeImmutable $openedAt = null)` | Fetches income from Stats API; rate is fixed for the life of the account |
| `deposit(string $userId, int $amountPence, ?DateTimeImmutable $at = null)` | Deposits pence into the user's own account |
| `calculateInterest(string $userId, ?DateTimeImmutable $asOf = null)` | Processes every due 3-day interest period up to `$asOf` |
| `listStatement(string $userId): array` | Returns all deposit and interest transactions in chronological order |

### Interest behaviour

- Formula: `balance × (annualRate / 100) × (3 / 365)` per period (amounts in pence).
- Payout only when accrued interest is at least **1 penny**; otherwise it carries forward.
- If several periods were missed, one `calculateInterest` call catches up all due periods (each dated on its scheduled day).

## Interest rates

| Annual rate | Monthly income |
|-------------|----------------|
| 0.5% | Unknown (`income` is `null`) |
| 0.93% | &lt; £5,000 |
| 1.02% | ≥ £5,000 |

Income from the Stats API is in **pence per month** (£5,000 = `500000`).

## Docker

```bash
docker compose run --rm app
```

## Makefile

```bash
make install
make test
```

## Submit

```bash
git bundle create YOUR-SURNAME-interest-account.bundle master
```

Replace `YOUR-SURNAME` and ensure `master` points at your submission branch.
