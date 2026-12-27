<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests;

use IQWorks\ConsentIQ\ConsentIQError;
use IQWorks\ConsentIQ\Http\HttpClient;
use IQWorks\ConsentIQ\Http\TransportException;
use IQWorks\ConsentIQ\Http\TransportResponse;
use IQWorks\ConsentIQ\Tests\Support\FakeTransport;
use PHPUnit\Framework\TestCase;

final class HttpClientTest extends TestCase
{
    private static function http(FakeTransport $transport, int $retries = 3, int $maxDelayMs = 0): HttpClient
    {
        return new HttpClient($transport, 1000, $retries, 0, $maxDelayMs);
    }

    private static function error(\Closure $call): ConsentIQError
    {
        try {
            $call();
        } catch (ConsentIQError $e) {
            return $e;
        }
        throw new \LogicException('No ConsentIQError');
    }

    public function testSendsNoContentTypeOrIdempotencyKeyWhenTheRequestHasNone(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, ['ok' => true]));
        $response = self::http($transport)->send('GET', 'https://consent.example.test/x');
        $this->assertArrayNotHasKey('Content-Type', $transport->requests[0]['headers']);
        $this->assertArrayNotHasKey('Idempotency-Key', $transport->requests[0]['headers']);
        $this->assertSame(['ok' => true], $response['body']);
    }

    public function testDoesNotRetryASuccessThatIsNotAJsonObject(): void
    {
        foreach (['', '[1]', '<html>'] as $body) {
            $transport = new FakeTransport(new TransportResponse(200, [], $body), FakeTransport::json(200, ['ok' => true]));
            $error = self::error(static fn () => self::http($transport)->send('GET', 'https://consent.example.test/x'));
            $this->assertSame(ConsentIQError::INVALID_RESPONSE, $error->errorCode);
            $this->assertSame(200, $error->status);
            $this->assertTrue($error->mayHaveSucceeded);
            $this->assertCount(1, $transport->requests);
        }
    }

    public function testIgnoresARetryAfterThatIsNotWholeSecondsOrADate(): void
    {
        foreach (['1.5', '1e3', '-1', ' 5x'] as $value) {
            $transport = new FakeTransport(FakeTransport::json(503, [], ['Retry-After' => $value]), FakeTransport::json(200, ['ok' => true]));
            $start = microtime(true);
            (new HttpClient($transport, 1000, 1, 0, 60_000))->send('GET', 'https://consent.example.test/x');
            $this->assertLessThan(0.5, microtime(true) - $start, "Waited for Retry-After {$value}");
        }
    }

    public function testRetriesAnOversizedFailureByItsStatus(): void
    {
        $transport = new FakeTransport(new TransportException('too large', tooLarge: true, status: 503), FakeTransport::json(200, ['ok' => true]));
        $this->assertSame(['ok' => true], self::http($transport)->send('GET', 'https://consent.example.test/x')['body']);
        $this->assertCount(2, $transport->requests);

        $transport = new FakeTransport(new TransportException('too large', tooLarge: true, status: 404));
        $error = self::error(static fn () => self::http($transport)->send('GET', 'https://consent.example.test/x'));
        $this->assertSame(ConsentIQError::HTTP_ERROR, $error->errorCode);
        $this->assertSame(404, $error->status);
        $this->assertFalse($error->mayHaveSucceeded);
    }

    public function testDoesNotRetryAnAnswerOverTheSizeCap(): void
    {
        $transport = new FakeTransport(new TransportException('too large', tooLarge: true, status: 200), FakeTransport::json(200, ['ok' => true]));
        $error = self::error(static fn () => self::http($transport)->send('POST', 'https://consent.example.test/x', '{}', null, 'key-12345678'));
        $this->assertSame(ConsentIQError::INVALID_RESPONSE, $error->errorCode);
        $this->assertSame(200, $error->status);
        $this->assertTrue($error->mayHaveSucceeded);
        $this->assertSame('key-12345678', $error->idempotencyKey);
        $this->assertCount(1, $transport->requests);
    }

    public function testAcceptsAnEmptyJsonObject(): void
    {
        $transport = new FakeTransport(new TransportResponse(200, [], '{}'));
        $this->assertSame([], self::http($transport)->send('GET', 'https://consent.example.test/x')['body']);
    }

    public function testSaysARequestMayHaveSucceededAfterAnEarlierLostAnswerEvenWhenALaterAttemptIsRefused(): void
    {
        $transport = new FakeTransport(
            new TransportException('reset'),
            FakeTransport::json(400, ['errorCode' => 'INVALID_INPUT', 'detail' => 'bad']),
        );
        $error = self::error(static fn () => self::http($transport)->send('POST', 'https://consent.example.test/x', '{}', null, 'key-12345678'));
        $this->assertSame('INVALID_INPUT', $error->errorCode);
        $this->assertTrue($error->mayHaveSucceeded);
        $this->assertSame('key-12345678', $error->idempotencyKey);
    }

    public function testDoesNotFlagA429AsMaybeSucceeded(): void
    {
        $limited = FakeTransport::json(429, ['errorCode' => 'RATE_LIMITED', 'detail' => 'slow down']);
        $transport = new FakeTransport($limited, $limited);
        $error = self::error(static fn () => self::http($transport, retries: 1)->send('GET', 'https://consent.example.test/x'));
        $this->assertSame('RATE_LIMITED', $error->errorCode);
        $this->assertFalse($error->mayHaveSucceeded);
        $this->assertCount(2, $transport->requests);
    }

    public function testRebuildsHeadersForEveryAttempt(): void
    {
        $transport = new FakeTransport(new TransportException('reset'), FakeTransport::json(200, ['ok' => true]));
        $n = 0;
        self::http($transport)->send('POST', 'https://consent.example.test/x', '{}', static function () use (&$n): array {
            $n++;
            return ['X-Attempt' => (string) $n];
        });
        $this->assertSame('1', $transport->requests[0]['headers']['X-Attempt']);
        $this->assertSame('2', $transport->requests[1]['headers']['X-Attempt']);
    }

    public function testHonorsRetryAfterCappedByMaxDelay(): void
    {
        $transport = new FakeTransport(
            FakeTransport::json(503, ['errorCode' => 'SERVICE_UNAVAILABLE'], ['Retry-After' => '1']),
            FakeTransport::json(200, ['ok' => true]),
        );
        $start = microtime(true);
        self::http($transport, maxDelayMs: 50)->send('GET', 'https://consent.example.test/x');
        $this->assertGreaterThanOrEqual(0.045, microtime(true) - $start);

        $transport = new FakeTransport(
            FakeTransport::json(503, [], ['Retry-After' => '60']),
            FakeTransport::json(200, ['ok' => true]),
        );
        $start = microtime(true);
        self::http($transport, maxDelayMs: 10)->send('GET', 'https://consent.example.test/x');
        $this->assertLessThan(1.0, microtime(true) - $start);
    }

    public function testHonorsARetryAfterDate(): void
    {
        $transport = new FakeTransport(
            FakeTransport::json(429, [], ['Retry-After' => gmdate('D, d M Y H:i:s \\G\\M\\T', time() + 2)]),
            FakeTransport::json(200, ['ok' => true]),
        );
        $start = microtime(true);
        self::http($transport, maxDelayMs: 3000)->send('GET', 'https://consent.example.test/x');
        // HTTP dates have whole seconds, so two seconds ahead is at least one second away.
        $this->assertGreaterThan(0.9, microtime(true) - $start);

        $transport = new FakeTransport(
            FakeTransport::json(429, [], ['Retry-After' => '99999999999999999999999']),
            FakeTransport::json(200, ['ok' => true]),
        );
        $start = microtime(true);
        self::http($transport, maxDelayMs: 5)->send('GET', 'https://consent.example.test/x');
        $this->assertLessThan(1.0, microtime(true) - $start);
    }

    public function testTreatsARedirectAsARefusalAndDoesNotRetryIt(): void
    {
        $transport = new FakeTransport(new TransportResponse(302, ['Location' => 'https://elsewhere.example.com/'], ''));
        $error = self::error(static fn () => self::http($transport)->send('POST', 'https://consent.example.test/x', '{}', null, 'key-12345678'));
        $this->assertSame(302, $error->status);
        $this->assertSame(ConsentIQError::HTTP_ERROR, $error->errorCode);
        $this->assertFalse($error->mayHaveSucceeded);
        $this->assertCount(1, $transport->requests);
    }

    public function testZeroRetriesMeansOneAttempt(): void
    {
        $transport = new FakeTransport(FakeTransport::json(503, []), FakeTransport::json(200, ['ok' => true]));
        self::error(static fn () => self::http($transport, retries: 0)->send('GET', 'https://consent.example.test/x'));
        $this->assertCount(1, $transport->requests);
    }

    public function testFallsBackToTheStatusWhenAFailureHasNoProblemBody(): void
    {
        $transport = new FakeTransport(new TransportResponse(502, [], '<html>Bad gateway</html>'));
        $error = self::error(static fn () => self::http($transport, retries: 0)->send('GET', 'https://consent.example.test/x'));
        $this->assertSame('ConsentIQ answered 502', $error->getMessage());
        $this->assertSame(ConsentIQError::HTTP_ERROR, $error->errorCode);
        $this->assertNull($error->apiErrorCode());
        $this->assertTrue($error->mayHaveSucceeded);
    }

    public function testReportsANetworkFailureAsNetworkError(): void
    {
        $transport = new FakeTransport(new TransportException('refused'));
        $error = self::error(static fn () => self::http($transport, retries: 0)->send('GET', 'https://consent.example.test/x'));
        $this->assertSame(ConsentIQError::NETWORK_ERROR, $error->errorCode);
        $this->assertSame('Could not reach ConsentIQ', $error->getMessage());
    }

    public function testRefusesNonsenseSettings(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new HttpClient(new FakeTransport(), 1000, -1, 0, 0);
    }
}
