<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests\Support;

use IQWorks\ConsentIQ\Http\Transport;
use IQWorks\ConsentIQ\Http\TransportException;
use IQWorks\ConsentIQ\Http\TransportResponse;

final class FakeTransport implements Transport
{
    /** @var list<array{method: string, url: string, headers: array<string, string>, body: ?string, timeoutMs: int}> */
    public array $requests = [];

    /** @var list<TransportResponse|TransportException> */
    private array $queue;

    public function __construct(TransportResponse|TransportException ...$answers)
    {
        $this->queue = array_values($answers);
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    public static function json(int $status, array $body, array $headers = []): TransportResponse
    {
        return new TransportResponse($status, $headers, json_encode($body, JSON_THROW_ON_ERROR));
    }

    public function send(string $method, string $url, array $headers, ?string $body, int $timeoutMs): TransportResponse
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'body' => $body, 'timeoutMs' => $timeoutMs];
        $next = array_shift($this->queue);
        if ($next === null) {
            throw new \LogicException('No answer left for ' . $method . ' ' . $url);
        }
        if ($next instanceof TransportException) {
            throw $next;
        }
        return $next;
    }

    /** @return array<string, mixed> */
    public function body(int $index): array
    {
        $body = $this->requests[$index]['body'] ?? null;
        if (!is_string($body)) {
            throw new \LogicException('The request had no body');
        }
        $decoded = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($decoded)) {
            throw new \LogicException('The request body is not a JSON object');
        }
        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

}
