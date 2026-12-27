<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Http;

use IQWorks\ConsentIQ\ConsentIQ;
use IQWorks\ConsentIQ\ConsentIQError;
use IQWorks\ConsentIQ\Generated\ConflictCode;
use IQWorks\ConsentIQ\Generated\Protocol;
use IQWorks\ConsentIQ\Internal\Support;

/**
 * Every request this SDK sends is safe to repeat: reads, a consent save carrying an Idempotency-Key,
 * and an inbound event carrying its event_id. So network failures, timeouts and transient statuses
 * are all retried with the same request.
 *
 * @internal
 */
final class HttpClient
{
    private const RETRY_STATUSES = [429, 500, 502, 503, 504];

    private readonly Transport $transport;

    public function __construct(
        ?Transport $transport,
        private readonly int $timeoutMs,
        private readonly int $retries,
        private readonly int $baseDelayMs,
        private readonly int $maxDelayMs,
    ) {
        if ($timeoutMs < 1) {
            throw new \InvalidArgumentException('timeoutMs must be at least 1');
        }
        if ($retries < 0 || $baseDelayMs < 0 || $maxDelayMs < 0) {
            throw new \InvalidArgumentException('retries, baseDelayMs and maxDelayMs cannot be negative');
        }
        $this->transport = $transport ?? new CurlTransport();
    }

    /**
     * @param (\Closure(): array<string, string>)|null $headers Rebuilt for every attempt, so a signed request carries a fresh timestamp.
     * @param string|null $idempotencyKey Sent as Idempotency-Key, and put on any error so the caller can repeat the request safely.
     * @return array{status: int, body: array<string, mixed>, headers: array<string, string>}
     */
    public function send(string $method, string $url, ?string $body = null, ?\Closure $headers = null, ?string $idempotencyKey = null): array
    {
        $lastError = null;
        $retryAfter = null;
        // Kept across attempts: a refusal that follows a lost answer does not undo what that attempt did.
        $mayHaveSucceeded = false;
        for ($attempt = 0; $attempt <= $this->retries; $attempt++) {
            if ($attempt > 0) {
                usleep($this->backoffMs($attempt - 1, $retryAfter) * 1000);
            }
            $requestHeaders = ['Accept' => 'application/json', 'User-Agent' => 'consentiq-php/' . ConsentIQ::VERSION];
            if ($body !== null) {
                $requestHeaders['Content-Type'] = 'application/json';
            }
            if ($idempotencyKey !== null) {
                $requestHeaders[Protocol::IDEMPOTENCY_HEADER] = $idempotencyKey;
            }
            if ($headers !== null) {
                $requestHeaders = array_merge($requestHeaders, $headers());
            }

            try {
                $response = $this->transport->send($method, $url, $requestHeaders, $body, $this->timeoutMs);
            } catch (TransportException $cause) {
                $failureStatus = $cause->status < 200 || $cause->status >= 300;
                if ($cause->tooLarge && !$failureStatus) {
                    throw new ConsentIQError(
                        'ConsentIQ answered with a body larger than ' . TransportResponse::MAX_BODY_BYTES . ' bytes',
                        status: $cause->status,
                        errorCode: ConsentIQError::INVALID_RESPONSE,
                        mayHaveSucceeded: true,
                        idempotencyKey: $idempotencyKey,
                        previous: $cause,
                    );
                }
                if (!$cause->tooLarge) {
                    $mayHaveSucceeded = true;
                    $lastError = new ConsentIQError(
                        $cause->timedOut ? 'ConsentIQ did not answer in time' : 'Could not reach ConsentIQ',
                        status: 0,
                        errorCode: $cause->timedOut ? ConsentIQError::TIMEOUT : ConsentIQError::NETWORK_ERROR,
                        mayHaveSucceeded: $mayHaveSucceeded,
                        idempotencyKey: $idempotencyKey,
                        previous: $cause,
                    );
                    $retryAfter = null;
                    continue;
                }
                // An oversized failure page is handled by its status, like any other failure.
                $response = new TransportResponse($cause->status, [], '');
            }

            $parsed = Support::decodeObject($response->body);
            $ok = $response->status >= 200 && $response->status < 300;
            if ($ok && $parsed !== null) {
                return ['status' => $response->status, 'body' => $parsed, 'headers' => $response->headers];
            }
            // Not retried: the request was processed, and sending it again would not change the answer.
            if ($ok) {
                throw new ConsentIQError(
                    'ConsentIQ answered with something other than a JSON object',
                    status: $response->status,
                    errorCode: ConsentIQError::INVALID_RESPONSE,
                    mayHaveSucceeded: true,
                    idempotencyKey: $idempotencyKey,
                );
            }

            $inProgress = $response->status === 409 && ($parsed['code'] ?? null) === ConflictCode::IdempotencyInProgress->value;
            if ($response->status >= 500 || $inProgress) {
                $mayHaveSucceeded = true;
            }
            $error = ConsentIQError::fromResponse($response->status, $parsed, $mayHaveSucceeded, $idempotencyKey);
            if (!$inProgress && !in_array($response->status, self::RETRY_STATUSES, true)) {
                throw $error;
            }
            $lastError = $error;
            $retryAfter = self::retryAfterMs($response->header('retry-after'));
        }
        assert($lastError instanceof ConsentIQError);
        throw $lastError;
    }

    private function backoffMs(int $attempt, ?float $retryAfterMs): int
    {
        $exponential = $this->baseDelayMs * (2.0 ** $attempt);
        $jittered = $exponential / 2 + (mt_rand() / mt_getrandmax()) * ($exponential / 2);
        return (int) min($retryAfterMs ?? $jittered, $this->maxDelayMs);
    }

    /** Retry-After as whole delta-seconds or an HTTP-date; anything else is ignored. Kept a float so a huge value is capped before any cast. */
    private static function retryAfterMs(?string $value): ?float
    {
        if ($value === null) {
            return null;
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (preg_match('/^[0-9]+$/D', $value) === 1) {
            return (float) $value * 1000;
        }
        $date = \DateTimeImmutable::createFromFormat(DATE_RFC7231, $value, new \DateTimeZone('UTC'));
        if ($date === false) {
            return null;
        }
        return max(0.0, ((float) $date->format('U.u') - microtime(true)) * 1000);
    }
}
