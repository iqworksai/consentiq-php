<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Http;

use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Sends through any PSR-18 client, such as the one your framework already configures.
 * Needs psr/http-client and psr/http-factory. Set the timeout on that client: PSR-18 has no
 * per-request timeout, so the SDK's timeoutMs does not apply, and a timeout reads as NETWORK_ERROR.
 * Configure it not to follow redirects (Symfony's HttpClient follows them by default; set max_redirects
 * to 0): the SDK treats a 3xx as a refusal, and a client that follows one can send the API key to another host.
 */
final class Psr18Transport implements Transport
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    public function send(string $method, string $url, array $headers, ?string $body, int $timeoutMs): TransportResponse
    {
        $request = $this->requestFactory->createRequest($method, $url);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($body !== null) {
            $request = $request->withBody($this->streamFactory->createStream($body));
        }
        try {
            $response = $this->client->sendRequest($request);
            $content = self::readCapped($response->getBody());
        } catch (ClientExceptionInterface | \RuntimeException $e) {
            throw new TransportException($e->getMessage(), false, $e);
        }
        if ($content === null) {
            throw new TransportException(
                'The answer is larger than ' . TransportResponse::MAX_BODY_BYTES . ' bytes',
                tooLarge: true,
                status: $response->getStatusCode(),
            );
        }
        $responseHeaders = [];
        foreach (array_keys($response->getHeaders()) as $name) {
            $responseHeaders[(string) $name] = $response->getHeaderLine((string) $name);
        }
        return new TransportResponse($response->getStatusCode(), $responseHeaders, $content);
    }

    private static function readCapped(StreamInterface $body): ?string
    {
        $content = '';
        while (!$body->eof()) {
            $content .= $body->read(65536);
            if (strlen($content) > TransportResponse::MAX_BODY_BYTES) {
                return null;
            }
        }
        return $content;
    }
}
