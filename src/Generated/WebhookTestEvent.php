<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** The webhook.test event, sent on demand to check an endpoint. Nobody subscribes to it. */
final readonly class WebhookTestEvent
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['data', 'delivery', 'id', 'occurred_at', 'organization_id', 'sent_at', 'source', 'type', 'version'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['data', 'delivery', 'id', 'occurred_at', 'organization_id', 'sent_at', 'source', 'type', 'version'];

    /** @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received. */
    public function __construct(
        public WebhookTestData $data,
        public WebhookDeliveryInfo $delivery,
        public string $id,
        public string $occurredAt,
        public string $organizationId,
        public string $sentAt,
        public string $source,
        public string $type,
        public string $version,
        public ?string $origin = null,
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
            throw new \InvalidArgumentException('WebhookTestEvent expects a JSON object');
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
                throw new \InvalidArgumentException('WebhookTestEvent needs the field ' . $key);
            }
        }
        return new self(
            data: WebhookTestData::fromArray((array) $data['data']),
            delivery: WebhookDeliveryInfo::fromArray((array) $data['delivery']),
            id: $data['id'],
            occurredAt: $data['occurred_at'],
            organizationId: $data['organization_id'],
            sentAt: $data['sent_at'],
            source: $data['source'],
            type: $data['type'],
            version: $data['version'],
            origin: $data['origin'] ?? null,
            additionalProperties: array_diff_key($data, array_flip(['data', 'delivery', 'id', 'occurred_at', 'organization_id', 'sent_at', 'source', 'type', 'version', 'origin'])),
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
            'sent_at' => $this->sentAt,
            'source' => $this->source,
            'type' => $this->type,
            'version' => $this->version,
        ];
        if ($this->origin !== null) {
            $out['origin'] = $this->origin;
        }
        return $out + $this->additionalProperties;
    }
}
