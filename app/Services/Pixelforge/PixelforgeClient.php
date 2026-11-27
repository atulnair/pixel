<?php

namespace App\Services\Pixelforge;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PixelforgeClient
{
    public function __construct(
        private readonly ?string $apiKey = null,
        private readonly ?string $baseUrl = null,
    ) {}

    private function key(): string
    {
        return $this->apiKey ?? (string) config('services.pixelforge.api_key');
    }

    private function url(string $path): string
    {
        return rtrim($this->baseUrl ?? config('services.pixelforge.base_url'), '/').'/'.ltrim($path, '/');
    }

    /**
     * @param  array{prompt: string, size?: string, quality?: string, reference_images?: list<string>, metadata?: array<string, string>}  $payload
     * @return array<string, mixed>
     *
     * @throws PixelforgeException
     */
    public function createGeneration(array $payload, string $idempotencyKey): array
    {
        return $this->request('POST', 'generations', $payload, [
            'Idempotency-Key' => $idempotencyKey,
        ], retryOnTransient: true);
    }

    /**
     * @return array<string, mixed>
     *
     * @throws PixelforgeException
     */
    public function getGeneration(string $id): array
    {
        return $this->request('GET', "generations/{$id}");
    }

    /**
     * @return array<string, mixed>
     *
     * @throws PixelforgeException
     */
    public function usage(?string $startDate = null, ?string $endDate = null): array
    {
        $query = array_filter([
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);

        return $this->request('GET', 'usage', query: $query);
    }

    /**
     * @param  array<string, mixed>  $body
     * @param  array<string, string>  $headers
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     *
     * @throws PixelforgeException
     */
    private function request(
        string $method,
        string $path,
        array $body = [],
        array $headers = [],
        array $query = [],
        bool $retryOnTransient = false,
        int $attempt = 1,
    ): array {
        $maxAttempts = $retryOnTransient ? 4 : 1;

        try {
            $pending = Http::withToken($this->key())
                ->acceptJson()
                ->timeout(30)
                ->withHeaders($headers);

            $response = match (Str::upper($method)) {
                'GET' => $pending->get($this->url($path), $query),
                'POST' => $pending->post($this->url($path), $body),
                default => throw new \InvalidArgumentException("Unsupported method {$method}"),
            };
        } catch (ConnectionException $e) {
            if ($attempt < $maxAttempts) {
                usleep(250_000 * $attempt);

                return $this->request($method, $path, $body, $headers, $query, $retryOnTransient, $attempt + 1);
            }

            throw new PixelforgeException('connection_error', $e->getMessage(), 0, previous: $e);
        }

        if ($response->successful()) {
            return $response->json();
        }

        if ($retryOnTransient && $this->isTransient($response) && $attempt < $maxAttempts) {
            $retryAfter = (int) ($response->header('Retry-After') ?: (2 ** $attempt));
            sleep(max(1, min($retryAfter, 10)));

            return $this->request($method, $path, $body, $headers, $query, $retryOnTransient, $attempt + 1);
        }

        $error = $response->json('error') ?? [];

        throw new PixelforgeException(
            code: (string) ($error['code'] ?? 'unknown_error'),
            message: (string) ($error['message'] ?? $response->body()),
            status: $response->status(),
            type: (string) ($error['type'] ?? 'api_error'),
            param: $error['param'] ?? null,
            errors: $error['errors'] ?? null,
            response: $response,
        );
    }

    private function isTransient(Response $response): bool
    {
        $code = $response->json('error.code');

        return in_array($code, ['overloaded', 'rate_limit_exceeded', 'concurrency_limit_exceeded'], true)
            || $response->status() === 503;
    }
}
