<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Tests;

use Chip\InterestAccount\Exception\AccountAlreadyExistsException;
use Chip\InterestAccount\Exception\AccountNotFoundException;
use Chip\InterestAccount\Exception\InvalidDepositException;
use Chip\InterestAccount\Exception\InvalidUserIdException;
use Chip\InterestAccount\Exception\StatsApiException;
use Chip\InterestAccount\InterestAccountLibrary;
use Chip\InterestAccount\Model\TransactionType;
use Chip\InterestAccount\Repository\InMemoryAccountRepository;
use Chip\InterestAccount\Tests\Stats\FakeStatsApiClient;
use PHPUnit\Framework\TestCase;

final class InterestAccountLibraryTest extends TestCase
{
    private const USER_ID = '88224979-406e-4e32-9458-55836e4e1f95';

    private FakeStatsApiClient $statsApi;

    private InMemoryAccountRepository $accounts;

    private InterestAccountLibrary $library;

    protected function setUp(): void
    {
        $this->statsApi = new FakeStatsApiClient();
        $this->accounts = new InMemoryAccountRepository();
        $this->library = new InterestAccountLibrary($this->accounts, $this->statsApi);
    }

    public function testOpenAccountAppliesHighIncomeRateToInterest(): void
    {
        $this->statsApi->setResponse(self::USER_ID, 600_000);

        $this->library->openAccount(self::USER_ID, new \DateTimeImmutable('2026-01-01'));
        self::assertSame(1.02, $this->accounts->findByUserId(self::USER_ID)->annualInterestRatePercent);

        $this->library->deposit(self::USER_ID, 1_000_000, new \DateTimeImmutable('2026-01-02'));
        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-04'));

        $statement = $this->library->listStatement(self::USER_ID);

        self::assertCount(2, $statement);
        self::assertSame(TransactionType::Deposit, $statement[0]->type);
        self::assertSame(TransactionType::Interest, $statement[1]->type);
        self::assertSame(83, $statement[1]->amountPence);
    }

    public function testUserCanHaveOnlyOneActiveAccount(): void
    {
        $this->statsApi->setResponse(self::USER_ID, null);

        $this->library->openAccount(self::USER_ID);

        $this->expectException(AccountAlreadyExistsException::class);
        $this->library->openAccount(self::USER_ID);
    }

    public function testDepositRequiresExistingAccount(): void
    {
        $this->expectException(AccountNotFoundException::class);
        $this->library->deposit(self::USER_ID, 100);
    }

    public function testInvalidUserIdIsRejected(): void
    {
        $this->expectException(InvalidUserIdException::class);
        $this->library->openAccount('not-a-uuid');
    }

    public function testNonPositiveDepositIsRejected(): void
    {
        $this->statsApi->setResponse(self::USER_ID, null);
        $this->library->openAccount(self::USER_ID);

        $this->expectException(InvalidDepositException::class);
        $this->library->deposit(self::USER_ID, 0);
    }

    public function testOpenAccountFailsWhenStatsApiFails(): void
    {
        $this->statsApi->willThrow(StatsApiException::requestFailed(self::USER_ID, 'service unavailable'));

        $this->expectException(StatsApiException::class);
        $this->library->openAccount(self::USER_ID);
    }

    public function testInterestRateRemainsFixedAfterAccountIsOpened(): void
    {
        $this->statsApi->setResponse(self::USER_ID, 600_000);
        $this->library->openAccount(self::USER_ID, new \DateTimeImmutable('2026-01-01'));

        $this->statsApi->setResponse(self::USER_ID, null);
        self::assertSame(1.02, $this->accounts->findByUserId(self::USER_ID)->annualInterestRatePercent);

        $this->library->deposit(self::USER_ID, 1_000_000, new \DateTimeImmutable('2026-01-01'));
        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-04'));

        $interest = $this->interestTransactions();
        self::assertCount(1, $interest);
        self::assertSame(83, $interest[0]->amountPence);
    }

    public function testMiddleIncomeTierReceives093PercentRate(): void
    {
        $this->statsApi->setResponse(self::USER_ID, 499_999);
        $this->library->openAccount(self::USER_ID, new \DateTimeImmutable('2026-01-01'));
        self::assertSame(0.93, $this->accounts->findByUserId(self::USER_ID)->annualInterestRatePercent);

        $this->library->deposit(self::USER_ID, 1_000_000, new \DateTimeImmutable('2026-01-01'));
        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-04'));

        $interest = $this->interestTransactions();
        self::assertCount(1, $interest);
        self::assertSame(76, $interest[0]->amountPence);
    }

    public function testSkippedInterestIsPaidOnSubsequentCycle(): void
    {
        $this->statsApi->setResponse(self::USER_ID, null);

        $this->library->openAccount(self::USER_ID, new \DateTimeImmutable('2026-01-01'));
        $this->library->deposit(self::USER_ID, 10_000, new \DateTimeImmutable('2026-01-01'));

        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-04'));
        self::assertCount(1, $this->library->listStatement(self::USER_ID));

        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-07'));
        self::assertCount(1, $this->library->listStatement(self::USER_ID));

        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-10'));
        self::assertNotEmpty($this->interestTransactions());
    }

    public function testInterestNotCalculatedBeforeThreeDayPeriod(): void
    {
        $this->statsApi->setResponse(self::USER_ID, 600_000);

        $this->library->openAccount(self::USER_ID, new \DateTimeImmutable('2026-01-01'));
        $this->library->deposit(self::USER_ID, 1_000_000, new \DateTimeImmutable('2026-01-02'));

        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-03'));

        self::assertCount(1, $this->library->listStatement(self::USER_ID));
    }

    public function testUnknownIncomeReceivesLowestRate(): void
    {
        $this->statsApi->setResponse(self::USER_ID, null);

        $this->library->openAccount(self::USER_ID, new \DateTimeImmutable('2026-01-01'));
        self::assertSame(0.5, $this->accounts->findByUserId(self::USER_ID)->annualInterestRatePercent);

        $this->library->deposit(self::USER_ID, 1_000_000, new \DateTimeImmutable('2026-01-01'));
        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-04'));

        $interest = $this->interestTransactions();
        self::assertCount(1, $interest);
        self::assertSame(41, $interest[0]->amountPence);
    }

    public function testCalculateInterestCatchesUpAllDueThreeDayPeriods(): void
    {
        $this->statsApi->setResponse(self::USER_ID, 600_000);
        $this->library->openAccount(self::USER_ID, new \DateTimeImmutable('2026-01-01'));
        $this->library->deposit(self::USER_ID, 1_000_000, new \DateTimeImmutable('2026-01-01'));

        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-12'));

        $interest = $this->interestTransactions();
        self::assertCount(3, $interest);
        self::assertSame(
            ['2026-01-04', '2026-01-07', '2026-01-10'],
            array_map(static fn ($t) => $t->occurredAt->format('Y-m-d'), $interest),
        );
    }

    public function testStatementListsTransactionsInChronologicalOrder(): void
    {
        $this->statsApi->setResponse(self::USER_ID, 600_000);
        $this->library->openAccount(self::USER_ID, new \DateTimeImmutable('2026-01-01'));
        $this->library->deposit(self::USER_ID, 500_000, new \DateTimeImmutable('2026-01-02'));
        $this->library->deposit(self::USER_ID, 500_000, new \DateTimeImmutable('2026-01-03'));
        $this->library->calculateInterest(self::USER_ID, new \DateTimeImmutable('2026-01-04'));

        $timestamps = array_map(
            static fn ($t) => $t->occurredAt->getTimestamp(),
            $this->library->listStatement(self::USER_ID),
        );

        $sorted = $timestamps;
        sort($sorted);
        self::assertSame($sorted, $timestamps);
    }

    /**
     * @return list<\Chip\InterestAccount\Model\Transaction>
     */
    private function interestTransactions(): array
    {
        return array_values(array_filter(
            $this->library->listStatement(self::USER_ID),
            static fn ($t) => $t->type === TransactionType::Interest,
        ));
    }
}
