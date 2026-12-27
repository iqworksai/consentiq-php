<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class ConsentWebhookCodeDecision
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['code', 'status'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['code', 'status'];

    /** @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received. */
    public function __construct(
        public string $code,
        public string $status,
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
            throw new \InvalidArgumentException('ConsentWebhookCodeDecision expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentWebhookCodeDecision needs the field ' . $key);
            }
        }
        return new self(
            code: $data['code'],
            status: $data['status'],
            additionalProperties: array_diff_key($data, array_flip(['code', 'status'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'code' => $this->code,
            'status' => $this->status,
        ];
        return $out + $this->additionalProperties;
    }
}
