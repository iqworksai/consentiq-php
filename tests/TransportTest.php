<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests;

use IQWorks\ConsentIQ\ConsentIQ;
use IQWorks\ConsentIQ\ConsentIQError;
use IQWorks\ConsentIQ\Http\CurlTransport;
use IQWorks\ConsentIQ\Http\Psr18Transport;
use IQWorks\ConsentIQ\Http\TransportException;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class TransportTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static string $base = '';

    public static function setUpBeforeClass(): void
    {
        $router = __DIR__ . '/Support/router.php';
        $port = self::freePort();
        $process = proc_open(
            [PHP_BINARY, '-S', "127.0.0.1:{$port}", $router],
            [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
        );
        if (!is_resource($process)) {
            throw new \RuntimeException('Could not start the test server');
        }
        self::$server = $process;
        self::$base = "http://127.0.0.1:{$port}";
        for ($i = 0; $i < 50; $i++) {
            $socket = @fsockopen('127.0.0.1', $port);
            if ($socket !== false) {
                fclose($socket);
                return;
            }
            usleep(100_000);
        }
        throw new \RuntimeException('The test server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$server !== null) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    private static function freePort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        if ($socket === false) {
            throw new \RuntimeException('No free port');
        }
        $name = (string) stream_socket_get_name($socket, false);
        fclose($socket);
        return (int) substr($name, strrpos($name, ':') + 1);
    }

    public function testCurlSendsTheRequestAndReadsStatusHeadersAndBody(): void
    {
        $response = (new CurlTransport())->send('POST', self::$base . '/echo', ['X-Test' => 'yes', 'Content-Type' => 'application/json'], '{"a":1}', 5000);
        $this->assertSame(201, $response->status);
        $this->assertSame('true', $response->header('Idempotent-Replayed'));
        $echo = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(['method' => 'POST', 'test' => 'yes', 'body' => '{"a":1}'], $echo);
    }

    public function testCurlReportsATimeoutAsTimedOut(): void
    {
        try {
            (new CurlTransport())->send('GET', self::$base . '/slow', [], null, 200);
            $this->fail('No timeout');
        } catch (TransportException $e) {
            $this->assertTrue($e->timedOut);
        }
    }

    public function testATimeoutAfterTheRequestWasSentSaysTheSaveMayHaveSucceeded(): void
    {
        $client = new ConsentIQ(self::$base, apiKey: 'iqk_test', timeoutMs: 200, retries: 1, baseDelayMs: 0, maxDelayMs: 0);
        try {
            $client->consents->record(token: 'slow', email: 'a@b.co', items: ['i' => true], idempotencyKey: 'order-12345678');
            $this->fail('No error');
        } catch (ConsentIQError $e) {
            $this->assertSame(ConsentIQError::TIMEOUT, $e->errorCode);
            $this->assertTrue($e->mayHaveSucceeded);
            $this->assertSame('order-12345678', $e->idempotencyKey);
        }
    }

    public function testCurlRefusesAnAnswerOverTheSizeCap(): void
    {
        try {
            (new CurlTransport())->send('GET', self::$base . '/huge', [], null, 10000);
            $this->fail('No error');
        } catch (TransportException $e) {
            $this->assertStringContainsString('larger than', $e->getMessage());
        }
    }

    public function testCurlDoesNotFollowRedirects(): void
    {
        $this->assertSame(302, (new CurlTransport())->send('GET', self::$base . '/redirect', [], null, 5000)->status);
    }

    public function testCurlReportsARefusedConnectionAsANetworkFailure(): void
    {
        try {
            (new CurlTransport())->send('GET', 'http://127.0.0.1:' . self::freePort() . '/', [], null, 2000);
            $this->fail('No error');
        } catch (TransportException $e) {
            $this->assertFalse($e->timedOut);
        }
    }

    public function testPsr18SendsThroughTheGivenClient(): void
    {
        $factory = new Psr17Factory();
        $client = new class () implements ClientInterface {
            public ?RequestInterface $last = null;

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $this->last = $request;
                return new Response(200, ['Idempotent-Replayed' => 'true', 'Content-Type' => 'application/json'], '{"success":true,"consentId":"c","proofHash":"h"}');
            }
        };
        $consentiq = new ConsentIQ('https://consent.example.test', apiKey: 'iqk_test', transport: new Psr18Transport($client, $factory, $factory));
        $result = $consentiq->consents->record(token: 't', email: 'a@b.co', items: ['i' => true], idempotencyKey: 'order-12345678');

        $this->assertTrue($result->replayed);
        $this->assertNotNull($client->last);
        $this->assertSame('POST', $client->last->getMethod());
        $this->assertSame('order-12345678', $client->last->getHeaderLine('Idempotency-Key'));
        $this->assertSame('Bearer iqk_test', $client->last->getHeaderLine('Authorization'));
        $this->assertStringContainsString('"mode":"api"', (string) $client->last->getBody());
    }

    public function testPsr18MapsAClientExceptionToANetworkFailure(): void
    {
        $factory = new Psr17Factory();
        $client = new class () implements ClientInterface {
            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                throw new class ($request) extends \RuntimeException implements NetworkExceptionInterface {
                    public function __construct(private readonly RequestInterface $request)
                    {
                        parent::__construct('down');
                    }

                    public function getRequest(): RequestInterface
                    {
                        return $this->request;
                    }
                };
            }
        };
        try {
            (new Psr18Transport($client, $factory, $factory))->send('GET', 'https://consent.example.test/', [], null, 1000);
            $this->fail('No error');
        } catch (TransportException $e) {
            $this->assertFalse($e->timedOut);
            $this->assertSame('down', $e->getMessage());
        }
    }
}
