<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** Any consent.* webhook. */
final readonly class ConsentWebhookEvent
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['data', 'delivery', 'id', 'occurred_at', 'organization_id', 'origin', 'sent_at', 'source', 'type', 'version'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['data', 'delivery', 'id', 'occurred_at', 'organization_id', 'origin', 'sent_at', 'source', 'type', 'version'];

    /**
     * @param string $id The event id; the same on every retry and replay, so a receiver can drop duplicates.
     * @param string $origin Where the event was raised: "database" for an event raised when a record changes.
     * @param string $type The event type. Kept a string so a receiver built today still parses an event type added later.
     * @param string $version The webhook contract version, a date in YYYY-MM-DD form. A new version is announced when the contract changes.
     * @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received.
     */
    public function __construct(
        public ConsentWebhookData $data,
        public WebhookEventDelivery $delivery,
        public string $id,
        public string $occurredAt,
        public string $organizationId,
        public string $origin,
        public string $sentAt,
        public string $source,
        public string $type,
        public string $version,
        public array $additionalProperties = [],
    ) {
    }

    /**
     * Decodes a JSON object. Unlike json_decode(..., true), an empty {} in an untyped field stays an object, so it is sent back as {}.
     *
     * @throws \JsonException when the text is not JSON
     * @throws \InvalidArgumentException when it is not an object or a required field is missing
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        if (!$data instanceof \stdClass) {
            throw new \InvalidArgumentException('ConsentWebhookEvent expects a JSON object');
        }
        return self::fromArray(get_object_vars($data));
    }

    /**
     * @param array<string, mixed> $data A decoded JSON object.
     * @throws \InvalidArgumentException when a required field is missing
     */
    public static function fromArray(array $data): self
    {
        foreach (self::REQUIRED_FIELDS as $key) {
            if (!array_key_exists($key, $data)) {
                throw new \InvalidArgumentException('ConsentWebhookEvent needs the field ' . $key);
            }
        }
        return new self(
            data: ConsentWebhookData::fromArray((array) $data['data']),
            delivery: WebhookEventDelivery::fromArray((array) $data['delivery']),
            id: $data['id'],
            occurredAt: $data['occurred_at'],
            organizationId: $data['organization_id'],
            origin: $data['origin'],
            sentAt: $data['sent_at'],
            source: $data['source'],
            type: $data['type'],
            version: $data['version'],
            additionalProperties: array_diff_key($data, array_flip(['data', 'delivery', 'id', 'occurred_at', 'organization_id', 'origin', 'sent_at', 'source', 'type', 'version'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'data' => $this->data->toArray(),
            'delivery' => $this->delivery->toArray(),
            'id' => $this->id,
            'occurred_at' => $this->occurredAt,
            'organization_id' => $this->organizationId,
            'origin' => $this->origin,
            'sent_at' => $this->sentAt,
            'source' => $this->source,
            'type' => $this->type,
            'version' => $this->version,
        ];
        return $out + $this->additionalProperties;
    }
}
