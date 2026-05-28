<?php

declare(strict_types=1);

namespace Chip\InterestAccount\Stats;

use Chip\InterestAccount\Exception\StatsApiException;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use JsonException;

final class GuzzleStatsApiClient implements StatsApiClientInterface
{
    public function __construct(
        private readonly ClientInterface $httpClient,
        private readonly string $baseUri = 'https://stats.dev.chip.test/',
    ) {
    }

    public function getUserStatistics(string $userId): UserStatistics
    {
        try {
            $response = $this->httpClient->request(
                'GET',
                rtrim($this->baseUri, '/') . '/users/' . $userId,
            );
        } catch (GuzzleException $e) {
            throw StatsApiException::requestFailed($userId, $e->getMessage());
        }

        if ($response->getStatusCode() !== 200) {
            throw StatsApiException::requestFailed(
                $userId,
                sprintf('unexpected status %d', $response->getStatusCode()),
            );
        }

        try {
            /** @var array{id?: mixed, income?: mixed}|null $payload */
            $payload = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw StatsApiException::requestFailed($userId, 'invalid JSON response');
        }

        if (!is_array($payload) || !isset($payload['id']) || !array_key_exists('income', $payload)) {
            throw StatsApiException::requestFailed($userId, 'invalid response body');
        }

        if ((string) $payload['id'] !== $userId) {
            throw StatsApiException::requestFailed($userId, 'response id does not match requested user');
        }

        $income = $payload['income'];

        if ($income !== null && !is_int($income)) {
            throw StatsApiException::requestFailed($userId, 'income must be integer or null');
        }

        return new UserStatistics($userId, $income);
    }
}
