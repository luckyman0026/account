<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Tests\Service;

use Chip\InterestAccount\Service\InterestRateResolver;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class InterestRateResolverTest extends TestCase
{
    private InterestRateResolver $resolver;

    protected function setUp(): void
    {
        $this->resolver = new InterestRateResolver();
    }

    #[DataProvider('incomeProvider')]
    public function testResolvesRateFromMonthlyIncome(?int $incomePence, float $expectedRate): void
    {
        self::assertSame($expectedRate, $this->resolver->resolve($incomePence));
    }

    public static function incomeProvider(): iterable
    {
        yield 'unknown income' => [null, 0.5];
        yield 'below threshold' => [499_999, 0.93];
        yield 'at threshold' => [500_000, 1.02];
        yield 'above threshold' => [600_000, 1.02];
    }
}
