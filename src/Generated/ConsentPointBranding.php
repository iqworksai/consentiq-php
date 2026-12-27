<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class ConsentPointBranding
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = [];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = [];

    /**
     * @param array<string, mixed>|null $presentation
     * @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received.
     */
    public function __construct(
        public ?string $companyName = null,
        public ?string $logoUrl = null,
        public ?array $presentation = null,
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
            throw new \InvalidArgumentException('ConsentPointBranding expects a JSON object');
        }
        return self::fromArray(get_object_vars($data));
    }

    /**
     * @param array<string, mixed> $data A decoded JSON object.
     */
    public static function fromArray(array $data): self
    {
        return new self(
            companyName: $data['companyName'] ?? null,
            logoUrl: $data['logoUrl'] ?? null,
            presentation: isset($data['presentation']) ? (array) $data['presentation'] : null,
            additionalProperties: array_diff_key($data, array_flip(['companyName', 'logoUrl', 'presentation'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [];
        if ($this->companyName !== null) {
            $out['companyName'] = $this->companyName;
        }
        if ($this->logoUrl !== null) {
            $out['logoUrl'] = $this->logoUrl;
        }
        if ($this->presentation !== null) {
            $out['presentation'] = (object) $this->presentation;
        }
        return $out + $this->additionalProperties;
    }
}
