<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class CapturedPurposeDecision
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['consentItemId', 'isRequired', 'label', 'status'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['consentItemId', 'isRequired', 'status'];

    public function __construct(
        public string $consentItemId,
        public bool $isRequired,
        public ?string $label,
        public string $status,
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
            throw new \InvalidArgumentException('CapturedPurposeDecision expects a JSON object');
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
                throw new \InvalidArgumentException('CapturedPurposeDecision needs the field ' . $key);
            }
        }
        return new self(
            consentItemId: $data['consentItemId'],
            isRequired: $data['isRequired'],
            label: $data['label'] ?? null,
            status: $data['status'],
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'consentItemId' => $this->consentItemId,
            'isRequired' => $this->isRequired,
            'label' => $this->label,
            'status' => $this->status,
        ];
        return $out;
    }
}
