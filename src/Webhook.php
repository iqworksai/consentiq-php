<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\Protocol;
use IQWorks\ConsentIQ\Generated\WebhookVerificationFailure;
use IQWorks\ConsentIQ\Internal\Support;

/** Verifies the webhooks ConsentIQ sends, and signs bodies the same way. */
final class Webhook
{
    private const TIMESTAMP = '/^[0-9]{1,12}$/D';
    private const SIGNATURE = '/^[0-9a-f]{64}$/iD';

    /**
     * The signature header value for a body: `t=<unix seconds>,v1=<hex HMAC-SHA256 of "<t>.<body>">`.
     *
     * @param string $rawBody The exact bytes sent.
     * @param int|null $timestamp Unix seconds; defaults to now.
     * @throws \InvalidArgumentException When the secret is empty.
     */
    public static function sign(string $rawBody, #[\SensitiveParameter] string $secret, ?int $timestamp = null): string
    {
        Support::requireSecret($secret);
        $timestamp ??= time();
        return "t={$timestamp},v1=" . self::hmacHex($secret, (string) $timestamp, $rawBody);
    }

    /**
     * Checks a webhook from ConsentIQ against its subscription's signing secret. Pass the raw request
     * body, such as file_get_contents('php://input'): the signature covers those bytes, so a body
     * decoded and re-encoded first will not verify.
     *
     * Any `v1` that matches verifies, so a webhook signed with both an old and a new secret during a
     * rotation passes. A header sent more than once is read as its values joined with ", ".
     *
     * @param array<array-key, mixed>|string|null $headers The request headers in any case (a value may be a
     *     list of values, as PSR-7's getHeaders() gives them), or $_SERVER, or the X-IQWorks-Signature
     *     value itself.
     * @param int|null $toleranceSeconds How far the signature's timestamp may be from now; defaults to 300.
     * @param int|null $now Unix seconds to check the timestamp against; defaults to now.
     * @throws \InvalidArgumentException When the secret is empty or the tolerance is negative.
     * @throws WebhookVerificationError When the webhook does not verify.
     */
    public static function verify(
        string $rawBody,
        array|string|null $headers,
        #[\SensitiveParameter] string $secret,
        ?int $toleranceSeconds = null,
        ?int $now = null,
    ): VerifiedWebhook {
        Support::requireSecret($secret);
        $tolerance = $toleranceSeconds ?? Protocol::SIGNATURE_TOLERANCE_SECONDS;
        if ($tolerance < 0) {
            throw new \InvalidArgumentException('toleranceSeconds cannot be negative');
        }
        $header = is_array($headers) ? self::readHeader($headers) : $headers;
        if ($header === null || $header === '') {
            throw new WebhookVerificationError(
                WebhookVerificationFailure::MissingSignature,
                'The ' . Protocol::SIGNATURE_HEADER . ' header is missing',
            );
        }
        $parts = self::parseSignature($header);
        if ($parts === null) {
            throw new WebhookVerificationError(
                WebhookVerificationFailure::MalformedSignature,
                'The ' . Protocol::SIGNATURE_HEADER . ' header is not t=<seconds>,v1=<64 hex characters>',
            );
        }

        if (abs(($now ?? time()) - (int) $parts['timestamp']) > $tolerance) {
            throw new WebhookVerificationError(
                WebhookVerificationFailure::TimestampOutOfTolerance,
                'The signature timestamp is too far from now',
            );
        }

        $expected = self::hmacHex($secret, $parts['timestamp'], $rawBody);
        $matched = false;
        // Every candidate is compared, so the time taken does not say which one matched.
        foreach ($parts['signatures'] as $candidate) {
            $matched = hash_equals($expected, strtolower($candidate)) || $matched;
        }
        if (!$matched) {
            throw new WebhookVerificationError(
                WebhookVerificationFailure::SignatureMismatch,
                'The signature does not match this body and secret',
            );
        }

        $event = Support::decodeObject($rawBody);
        if ($event === null) {
            throw new WebhookVerificationError(WebhookVerificationFailure::InvalidPayload, 'The body is not a JSON object');
        }
        if (!isset($event['type']) || !is_string($event['type'])) {
            throw new WebhookVerificationError(WebhookVerificationFailure::InvalidPayload, 'The body is not a ConsentIQ event');
        }
        return new VerifiedWebhook($event, $rawBody);
    }

    private static function hmacHex(string $secret, string $timestamp, string $body): string
    {
        return hash_hmac(Support::hmacAlgorithm(Protocol::SIGNATURE_ALGORITHM), "{$timestamp}.{$body}", $secret);
    }

    /** @param array<array-key, mixed> $headers */
    private static function readHeader(array $headers): ?string
    {
        $name = strtolower(Protocol::SIGNATURE_HEADER);
        $serverName = 'HTTP_' . strtoupper(str_replace('-', '_', Protocol::SIGNATURE_HEADER));
        $values = [];
        foreach ($headers as $key => $value) {
            $key = (string) $key;
            if (strtolower($key) !== $name && $key !== $serverName) {
                continue;
            }
            foreach (is_array($value) ? $value : [$value] as $one) {
                if (is_string($one)) {
                    $values[] = $one;
                }
            }
        }
        return $values === [] ? null : implode(', ', $values);
    }

    /**
     * Read as the server reads it: each comma-separated part is trimmed as JavaScript trims, and split at its first `=`;
     * the last `t` counts and must be 1 to 12 ASCII digits; every `v1` of exactly 64 hex characters
     * is a candidate, and any other `v1` is ignored.
     *
     * @return array{timestamp: string, signatures: list<string>}|null
     */
    private static function parseSignature(string $header): ?array
    {
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $piece) {
            $piece = Support::jsTrim($piece);
            if ($piece === null) {
                return null;
            }
            $eq = strpos($piece, '=');
            if ($eq === false || $eq === 0) {
                continue;
            }
            $key = (string) Support::jsTrim(substr($piece, 0, $eq));
            $value = (string) Support::jsTrim(substr($piece, $eq + 1));
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1' && preg_match(self::SIGNATURE, $value) === 1) {
                $signatures[] = $value;
            }
        }
        if ($timestamp === null || preg_match(self::TIMESTAMP, $timestamp) !== 1 || $signatures === []) {
            return null;
        }
        return ['timestamp' => $timestamp, 'signatures' => $signatures];
    }
}
