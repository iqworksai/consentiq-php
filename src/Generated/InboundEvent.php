<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class InboundEvent
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['event_id', 'type'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['event_id', 'type'];

    /**
     * @param string $eventId Your own ID for the event. A resend with the same ID is not applied twice.
     * @param string $type The endpoint must be set to accept this type.
     * @param array<string, bool>|null $decisions Consent events: consent item ID to true (granted) or false (withdrawn).
     * @param InboundIdentifier|null $identifier Consent events: the person, by email or phone number.
     * @param string|null $occurredAt When it happened in your system. Defaults to now.
     * @param string|null $requestId dsr.status_update: the ID ConsentIQ shows for the request, such as DSR-0042.
     * @param string|null $status dsr.status_update: the new status.
     */
    public function __construct(
        public string $eventId,
        public string $type,
        public ?array $decisions = null,
        public ?InboundIdentifier $identifier = null,
        public ?string $occurredAt = null,
        public ?string $requestId = null,
        public ?string $status = null,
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
            throw new \InvalidArgumentException('InboundEvent expects a JSON object');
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
                throw new \InvalidArgumentException('InboundEvent needs the field ' . $key);
            }
        }
        return new self(
            eventId: $data['event_id'],
            type: $data['type'],
            decisions: isset($data['decisions']) ? (array) $data['decisions'] : null,
            identifier: isset($data['identifier']) ? InboundIdentifier::fromArray((array) $data['identifier']) : null,
            occurredAt: $data['occurred_at'] ?? null,
            requestId: $data['request_id'] ?? null,
            status: $data['status'] ?? null,
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'event_id' => $this->eventId,
            'type' => $this->type,
        ];
        if ($this->decisions !== null) {
            $out['decisions'] = (object) $this->decisions;
        }
        if ($this->identifier !== null) {
            $out['identifier'] = $this->identifier->toArray();
        }
        if ($this->occurredAt !== null) {
            $out['occurred_at'] = $this->occurredAt;
        }
        if ($this->requestId !== null) {
            $out['request_id'] = $this->requestId;
        }
        if ($this->status !== null) {
            $out['status'] = $this->status;
        }
        return $out;
    }
}
