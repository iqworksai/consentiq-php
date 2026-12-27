<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\InboundDsrStatus;
use IQWorks\ConsentIQ\Generated\InboundEvent;
use IQWorks\ConsentIQ\Generated\InboundEventType;
use IQWorks\ConsentIQ\Generated\InboundIdentifier;
use IQWorks\ConsentIQ\Generated\InboundResponse;
use IQWorks\ConsentIQ\Generated\Operations;
use IQWorks\ConsentIQ\Generated\Protocol;
use IQWorks\ConsentIQ\Http\HttpClient;
use IQWorks\ConsentIQ\Http\Transport;
use IQWorks\ConsentIQ\Internal\Parse;
use IQWorks\ConsentIQ\Internal\RefusesSerialization;
use IQWorks\ConsentIQ\Internal\Secret;
use IQWorks\ConsentIQ\Internal\Support;

/**
 * Sends events to a ConsentIQ inbound webhook endpoint. Each request is signed afresh on every
 * attempt, and a resend keeps the same event_id, so ConsentIQ applies an event once however many
 * times it arrives. Needs no API key.
 */
final class InboundWebhook
{
    use RefusesSerialization;

    private readonly HttpClient $http;
    private readonly Secret $secret;

    /**
     * @param string $url The endpoint URL from Settings > Inbound webhooks in ConsentIQ.
     * @param string $secret The endpoint's signing secret, shown once when it was created.
     */
    public function __construct(
        private readonly string $url,
        #[\SensitiveParameter] string $secret,
        int $timeoutMs = 10_000,
        int $retries = 3,
        int $baseDelayMs = 500,
        int $maxDelayMs = 30_000,
        ?Transport $transport = null,
    ) {
        if (preg_match('#^https?://#', $url) !== 1) {
            throw new \InvalidArgumentException('url must be the endpoint URL from ConsentIQ, starting with https://');
        }
        Support::requireSecret($secret);
        $this->secret = new Secret($secret);
        $this->http = new HttpClient($transport, $timeoutMs, $retries, $baseDelayMs, $maxDelayMs);
    }

    /** @return array<string, mixed> What var_dump() and print_r() show: the URL, never the secret. */
    public function __debugInfo(): array
    {
        return ['url' => $this->url, 'secret' => '[redacted]'];
    }

    /**
     * Records consent the person gave in one of your own systems.
     *
     * @param array<array-key, bool> $decisions Consent item ID to true (granted) or false (withdrawn), 1 to 200 items.
     * @param string|null $eventId Your own ID for this event; a resend with the same ID is ignored. Generated when omitted.
     * @param \DateTimeInterface|string|null $occurredAt When it happened in your system; now when omitted.
     * @throws ConsentIQError
     */
    public function assertConsent(
        InboundIdentifier $identifier,
        array $decisions,
        ?string $eventId = null,
        \DateTimeInterface|string|null $occurredAt = null,
    ): InboundResult {
        return $this->consent(InboundEventType::ConsentAsserted, $identifier, $decisions, $eventId, $occurredAt);
    }

    /**
     * Records a withdrawal the person made in one of your own systems.
     *
     * @param array<array-key, bool> $decisions Consent item ID to true (granted) or false (withdrawn), 1 to 200 items.
     * @param string|null $eventId Your own ID for this event; a resend with the same ID is ignored. Generated when omitted.
     * @param \DateTimeInterface|string|null $occurredAt When it happened in your system; now when omitted.
     * @throws ConsentIQError
     */
    public function withdrawConsent(
        InboundIdentifier $identifier,
        array $decisions,
        ?string $eventId = null,
        \DateTimeInterface|string|null $occurredAt = null,
    ): InboundResult {
        return $this->consent(InboundEventType::ConsentWithdrawn, $identifier, $decisions, $eventId, $occurredAt);
    }

    /**
     * Closes a rights request that your own team fulfilled or rejected.
     *
     * @param string $requestId The ID ConsentIQ shows for the request, such as DSR-0042.
     * @throws ConsentIQError
     */
    public function updateDsrStatus(
        string $requestId,
        InboundDsrStatus $status,
        ?string $eventId = null,
        \DateTimeInterface|string|null $occurredAt = null,
    ): InboundResult {
        $event = new InboundEvent(
            eventId: $eventId ?? Support::uuid(),
            type: InboundEventType::DsrStatusUpdate->value,
            occurredAt: Support::isoTime($occurredAt),
            requestId: $requestId,
            status: $status->value,
        );
        return $this->send($event);
    }

    /** @param array<array-key, bool> $decisions */
    private function consent(
        InboundEventType $type,
        InboundIdentifier $identifier,
        array $decisions,
        ?string $eventId,
        \DateTimeInterface|string|null $occurredAt,
    ): InboundResult {
        $event = new InboundEvent(
            eventId: $eventId ?? Support::uuid(),
            type: $type->value,
            decisions: $decisions,
            identifier: $identifier,
            occurredAt: Support::isoTime($occurredAt),
        );
        return $this->send($event);
    }

    private function send(InboundEvent $event): InboundResult
    {
        $body = Support::encodeJson($event->toArray());
        $secret = $this->secret->reveal();
        $response = $this->http->send(
            Operations::sendInboundEvent()->method,
            $this->url,
            $body,
            static fn (): array => [Protocol::SIGNATURE_HEADER => Webhook::sign($body, $secret)],
        );
        $answer = Parse::model(static fn () => InboundResponse::fromArray($response['body']), $response['status'], true, null);
        return new InboundResult(
            eventId: $event->eventId,
            id: $answer->eventId,
            status: $answer->status,
            duplicate: $answer->duplicate ?? false,
        );
    }
}
