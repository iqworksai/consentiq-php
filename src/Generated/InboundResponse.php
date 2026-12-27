<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class InboundResponse
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['event_id', 'status', 'success'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['event_id', 'status', 'success'];

    /** @param string $eventId ConsentIQ's ID for the event. */
    public function __construct(
        public string $eventId,
        public string $status,
        public bool $success,
        public ?bool $duplicate = null,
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
            throw new \InvalidArgumentException('InboundResponse expects a JSON object');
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
                throw new \InvalidArgumentException('InboundResponse needs the field ' . $key);
            }
        }
        return new self(
            eventId: $data['event_id'],
            status: $data['status'],
            success: $data['success'],
            duplicate: $data['duplicate'] ?? null,
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'event_id' => $this->eventId,
            'status' => $this->status,
            'success' => $this->success,
        ];
        if ($this->duplicate !== null) {
            $out['duplicate'] = $this->duplicate;
        }
        return $out;
    }
}
