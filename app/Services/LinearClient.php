<?php

namespace App\Services;

use App\Exceptions\Linear\LinearAuthException;
use App\Exceptions\Linear\LinearClientException;
use App\Exceptions\Linear\LinearNotFoundException;
use App\Exceptions\Linear\LinearRateLimitException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LinearClient
{
    public const TIMEOUT_SECONDS = 15;

    public const MAX_LOGGED_BODY_LENGTH = 1000;

    public function __construct(private string $apiToken) {}

    private function http(): PendingRequest
    {
        return Http::withHeaders([
            'Authorization' => $this->apiToken,
            'Accept' => 'application/json',
        ])->timeout(self::TIMEOUT_SECONDS);
    }

    /**
     * @param  array<string, mixed>  $variables
     * @return array<string, mixed>
     */
    public function query(string $query, array $variables = []): array
    {
        $response = $this->http()->post('https://api.linear.app/graphql', [
            'query' => $query,
            'variables' => (object) $variables,
        ]);

        return $this->handleResponse($response);
    }

    /**
     * @return array<string, mixed>
     */
    private function handleResponse(Response $response): array
    {
        $status = $response->status();

        if ($status === 401) {
            throw new LinearAuthException('Linear authentication failed.');
        }

        if ($status === 429) {
            throw new LinearRateLimitException((int) ($response->header('Retry-After') ?: 60));
        }

        $json = $response->json();
        $json = is_array($json) ? $json : [];

        if ($status < 200 || $status >= 300) {
            if (! empty($json['errors']) && is_array($json['errors'])) {
                $this->throwGraphqlErrors($json['errors'], $status);
            }

            Log::warning('Linear API returned a non-2xx response.', ['status' => $status, 'body' => mb_substr($response->body(), 0, self::MAX_LOGGED_BODY_LENGTH)]);

            throw new LinearClientException($status, "Linear returned an unexpected response (HTTP {$status}).");
        }

        if (! empty($json['errors'])) {
            $this->throwGraphqlErrors($json['errors']);
        }

        return $json['data'] ?? [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $errors
     */
    private function throwGraphqlErrors(array $errors, int $status = 200): never
    {
        $codes = array_map(fn (array $error) => (string) ($error['extensions']['code'] ?? ''), $errors);

        if (in_array('RATELIMITED', $codes, true)) {
            throw new LinearRateLimitException(60);
        }

        if (array_intersect($codes, ['AUTHENTICATION_ERROR', 'UNAUTHENTICATED', 'AUTHENTICATION_REQUIRED'])) {
            throw new LinearAuthException('Linear authentication failed.');
        }

        $messages = implode('; ', array_map(fn (array $error) => (string) ($error['message'] ?? 'Unknown error'), $errors));

        if (preg_match('/entity not found/i', $messages) === 1) {
            throw new LinearNotFoundException($messages);
        }

        throw new LinearClientException($status, $messages);
    }
}
