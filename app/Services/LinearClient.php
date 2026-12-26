<?php

namespace App\Services;

use App\Exceptions\Linear\LinearAuthException;
use App\Exceptions\Linear\LinearClientException;
use App\Exceptions\Linear\LinearRateLimitException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

class LinearClient
{
    public function __construct(private string $apiToken) {}

    private function http(): PendingRequest
    {
        return Http::withHeaders([
            'Authorization' => $this->apiToken,
            'Accept' => 'application/json',
        ]);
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

        if ($status < 200 || $status >= 300) {
            throw new LinearClientException($status, $response->body());
        }

        $json = $response->json() ?? [];

        if (! empty($json['errors'])) {
            $this->throwGraphqlErrors($json['errors']);
        }

        return $json['data'] ?? [];
    }

    /**
     * @param  array<int, array<string, mixed>>  $errors
     */
    private function throwGraphqlErrors(array $errors): never
    {
        $codes = array_map(fn (array $error) => (string) ($error['extensions']['code'] ?? ''), $errors);

        if (in_array('RATELIMITED', $codes, true)) {
            throw new LinearRateLimitException(60);
        }

        if (array_intersect($codes, ['AUTHENTICATION_ERROR', 'UNAUTHENTICATED', 'AUTHENTICATION_REQUIRED'])) {
            throw new LinearAuthException('Linear authentication failed.');
        }

        $messages = implode('; ', array_map(fn (array $error) => (string) ($error['message'] ?? 'Unknown error'), $errors));

        throw new LinearClientException(200, $messages);
    }
}
