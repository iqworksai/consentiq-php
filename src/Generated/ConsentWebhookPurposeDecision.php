<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class ConsentWebhookPurposeDecision
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['consent_item_id', 'is_required', 'label', 'status'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['consent_item_id', 'status'];

    /** @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received. */
    public function __construct(
        public string $consentItemId,
        public ?bool $isRequired,
        public ?string $label,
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
            throw new \InvalidArgumentException('ConsentWebhookPurposeDecision expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentWebhookPurposeDecision needs the field ' . $key);
            }
        }
        return new self(
            consentItemId: $data['consent_item_id'],
            isRequired: $data['is_required'] ?? null,
            label: $data['label'] ?? null,
            status: $data['status'],
            additionalProperties: array_diff_key($data, array_flip(['consent_item_id', 'is_required', 'label', 'status'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'consent_item_id' => $this->consentItemId,
            'is_required' => $this->isRequired,
            'label' => $this->label,
            'status' => $this->status,
        ];
        return $out + $this->additionalProperties;
    }
}
