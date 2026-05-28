<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Tests\Stats;

use Chip\InterestAccount\Exception\StatsApiException;
use Chip\InterestAccount\Stats\GuzzleStatsApiClient;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;

final class GuzzleStatsApiClientTest extends TestCase
{
    private const USER_ID = '88224979-406e-4e32-9458-55836e4e1f95';

    public function testParsesSuccessfulResponse(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'id' => self::USER_ID,
                'income' => 499999,
            ], JSON_THROW_ON_ERROR)),
        ]);

        $client = new GuzzleStatsApiClient(new Client(['handler' => HandlerStack::create($mock)]));

        $stats = $client->getUserStatistics(self::USER_ID);

        self::assertSame(self::USER_ID, $stats->id);
        self::assertSame(499999, $stats->monthlyIncomePence);
    }

    public function testNon200ResponseIsTreatedAsError(): void
    {
        $mock = new MockHandler([
            new Response(500, [], json_encode(['code' => 100, 'message' => 'Unexpected error'])),
        ]);

        $client = new GuzzleStatsApiClient(new Client(['handler' => HandlerStack::create($mock)]));

        $this->expectException(StatsApiException::class);
        $client->getUserStatistics(self::USER_ID);
    }

    public function testMismatchedUserIdInResponseIsTreatedAsError(): void
    {
        $mock = new MockHandler([
            new Response(200, [], json_encode([
                'id' => '00000000-0000-4000-8000-000000000001',
                'income' => 100,
            ], JSON_THROW_ON_ERROR)),
        ]);

        $client = new GuzzleStatsApiClient(new Client(['handler' => HandlerStack::create($mock)]));

        $this->expectException(StatsApiException::class);
        $this->expectExceptionMessage('response id does not match');
        $client->getUserStatistics(self::USER_ID);
    }

    public function testInvalidJsonResponseIsTreatedAsError(): void
    {
        $mock = new MockHandler([
            new Response(200, [], 'not-json'),
        ]);

        $client = new GuzzleStatsApiClient(new Client(['handler' => HandlerStack::create($mock)]));

        $this->expectException(StatsApiException::class);
        $this->expectExceptionMessage('invalid JSON');
        $client->getUserStatistics(self::USER_ID);
    }
}
