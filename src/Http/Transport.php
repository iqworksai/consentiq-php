<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Http;

/**
 * Sends one HTTP request. The SDK uses CurlTransport unless you pass another, such as Psr18Transport.
 * Retries, timeouts across attempts and error mapping stay in the SDK: a transport sends once.
 */
interface Transport
{
    /**
     * @param array<string, string> $headers
     * @param int $timeoutMs How long this one attempt may take, including reading the body.
     * @throws TransportException When no complete answer arrived.
     */
    public function send(string $method, string $url, array $headers, ?string $body, int $timeoutMs): TransportResponse;
}
