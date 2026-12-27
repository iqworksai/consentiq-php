<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\Operation;
use IQWorks\ConsentIQ\Http\CurlTransport;
use IQWorks\ConsentIQ\Http\HttpClient;
use IQWorks\ConsentIQ\Http\Transport;
use IQWorks\ConsentIQ\Internal\RefusesSerialization;
use IQWorks\ConsentIQ\Internal\Support;

/**
 * The ConsentIQ server client. Keep the API key and secrets on your server: never send them to a
 * browser or an app.
 */
final class ConsentIQ
{
    use RefusesSerialization;

    public const VERSION = '0.1.0';

    public readonly ConsentPoints $consentPoints;
    public readonly Consents $consents;

    private readonly string $baseUrl;
    private readonly HttpClient $http;
    private readonly Transport $transport;

    /**
     * @param string $baseUrl The ConsentIQ host your properties live on, as the integration guide shows it.
     * @param string|null $apiKey A server API key (iqk_...) from the property's Credentials. Needed to record consent.
     * @param string|null $identitySecret The property's identity secret. Needed for consents->status() unless you pass identityToken.
     * @param int $timeoutMs Per-attempt timeout in milliseconds.
     * @param int $retries Retries after the first attempt.
     * @param int $baseDelayMs First backoff in milliseconds, doubled each retry.
     * @param int $maxDelayMs Ceiling on any one wait, including a server's Retry-After.
     * @param Transport|null $transport How requests are sent; ext-curl by default. Pass a Psr18Transport to use your own client.
     */
    public function __construct(
        string $baseUrl,
        #[\SensitiveParameter] ?string $apiKey = null,
        #[\SensitiveParameter] ?string $identitySecret = null,
        private readonly int $timeoutMs = 10_000,
        private readonly int $retries = 3,
        private readonly int $baseDelayMs = 500,
        private readonly int $maxDelayMs = 30_000,
        ?Transport $transport = null,
    ) {
        if (preg_match('#^https?://#', $baseUrl) !== 1) {
            throw new \InvalidArgumentException(
                'baseUrl is required: the ConsentIQ host from the integration guide, starting with https://'
            );
        }
        if ($apiKey !== null) {
            Support::requireSecret($apiKey, 'apiKey');
            Support::requireHeaderValue($apiKey, 'apiKey');
        }
        if ($identitySecret !== null) {
            Support::requireSecret($identitySecret, 'identitySecret');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->transport = $transport ?? new CurlTransport();
        $this->http = new HttpClient($this->transport, $timeoutMs, $retries, $baseDelayMs, $maxDelayMs);
        $url = fn (Operation $operation, array $path = [], array $query = []): string => $this->url($operation, $path, $query);
        $this->consentPoints = new ConsentPoints($this->http, $url);
        $this->consents = new Consents($this->http, $url, $apiKey, $identitySecret);
    }

    /**
     * An inbound webhook endpoint, sharing this client's transport and its retry and timeout settings.
     *
     * @param string $url The endpoint URL from Settings > Inbound webhooks in ConsentIQ.
     * @param string $secret The endpoint's signing secret, shown once when it was created.
     */
    public function inboundWebhook(string $url, #[\SensitiveParameter] string $secret): InboundWebhook
    {
        return new InboundWebhook(
            $url,
            $secret,
            timeoutMs: $this->timeoutMs,
            retries: $this->retries,
            baseDelayMs: $this->baseDelayMs,
            maxDelayMs: $this->maxDelayMs,
            transport: $this->transport,
        );
    }

    /** @return array<string, mixed> What var_dump() and print_r() show: the settings, never the key or secret. */
    public function __debugInfo(): array
    {
        return ['baseUrl' => $this->baseUrl, 'consents' => $this->consents, 'timeoutMs' => $this->timeoutMs, 'retries' => $this->retries];
    }

    /**
     * @param array<string, string> $path
     * @param array<string, string|null> $query
     */
    private function url(Operation $operation, array $path, array $query): string
    {
        $filled = $operation->buildPath($path);
        $search = http_build_query(
            array_filter($query, static fn (?string $v): bool => $v !== null && $v !== ''),
            '',
            '&',
            PHP_QUERY_RFC3986,
        );
        return $this->baseUrl . $filled . ($search !== '' ? "?{$search}" : '');
    }
}
