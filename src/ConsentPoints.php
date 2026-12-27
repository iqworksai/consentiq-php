<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\ConsentPoint;
use IQWorks\ConsentIQ\Generated\Operations;
use IQWorks\ConsentIQ\Http\HttpClient;
use IQWorks\ConsentIQ\Internal\Parse;
use IQWorks\ConsentIQ\Internal\RefusesSerialization;

/** Reads consent points: the consent pages a property publishes. */
final class ConsentPoints
{
    use RefusesSerialization;

    /**
     * @internal Reach it as $consentiq->consentPoints.
     * @param \Closure(\IQWorks\ConsentIQ\Generated\Operation, array<string, string>=, array<string, string|null>=): string $url
     */
    public function __construct(
        private readonly HttpClient $http,
        private readonly \Closure $url,
    ) {
    }

    /**
     * Reads a consent point, with its consent items and notice text.
     *
     * @param string $token The consent point token.
     * @param string|null $lang A language code; the page's default language when omitted.
     * @throws ConsentIQError
     */
    public function get(string $token, ?string $lang = null): ConsentPoint
    {
        $operation = Operations::getConsentPoint();
        $response = $this->http->send($operation->method, ($this->url)($operation, ['token' => $token], ['lang' => $lang]));
        return Parse::model(static fn () => ConsentPoint::fromArray($response['body']), $response['status'], true, null);
    }
}
