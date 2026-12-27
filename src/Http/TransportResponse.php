<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Http;

final class TransportResponse
{
    /** The most of an answer's body a transport reads; a larger one fails as a network error. */
    public const MAX_BODY_BYTES = 10 * 1024 * 1024;

    /** @var array<string, string> */
    public readonly array $headers;

    /** @param array<string, string> $headers Any case; stored with lower-case names. */
    public function __construct(
        public readonly int $status,
        array $headers,
        public readonly string $body,
    ) {
        $this->headers = array_change_key_case($headers, CASE_LOWER);
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }
}
