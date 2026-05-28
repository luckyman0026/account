<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Tests\Service;

use Chip\InterestAccount\Model\Account;
use Chip\InterestAccount\Service\InterestCalculator;
use PHPUnit\Framework\TestCase;

final class InterestCalculatorTest extends TestCase
{
    private const USER_ID = '88224979-406e-4e32-9458-55836e4e1f95';

    public function testAccruesSubPennyInterestUntilNextPayout(): void
    {
        $openedAt = new \DateTimeImmutable('2026-01-01');
        $account = new Account(self::USER_ID, 0.5, $openedAt, $openedAt->modify('+3 days'));
        $account->deposit(100, $openedAt);

        $calculator = new InterestCalculator();
        $result = $calculator->calculate($account);

        self::assertSame(0, $result['payoutPence']);
        self::assertGreaterThan(0.0, $result['remainingAccruedPence']);
        self::assertLessThan(1.0, $result['remainingAccruedPence']);
    }

    public function testPaysOutWhenAccruedInterestReachesOnePenny(): void
    {
        $openedAt = new \DateTimeImmutable('2026-01-01');
        $account = new Account(self::USER_ID, 1.02, $openedAt, $openedAt->modify('+3 days'));
        $account->deposit(1_000_000, $openedAt);
        $account->recordInterestCycle(0, 0.9, $openedAt);

        $calculator = new InterestCalculator();
        $result = $calculator->calculate($account);

        self::assertGreaterThanOrEqual(1, $result['payoutPence']);
    }

    public function testIsDueWhenAsOfReachesNextInterestDate(): void
    {
        $openedAt = new \DateTimeImmutable('2026-01-01');
        $account = new Account(self::USER_ID, 0.93, $openedAt, new \DateTimeImmutable('2026-01-04'));

        $calculator = new InterestCalculator();

        self::assertFalse($calculator->isDue($account, new \DateTimeImmutable('2026-01-03')));
        self::assertTrue($calculator->isDue($account, new \DateTimeImmutable('2026-01-04')));
    }
}
