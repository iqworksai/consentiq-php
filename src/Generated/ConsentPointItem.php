<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class ConsentPointItem
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['consent_item_id', 'data_items', 'description', 'is_required', 'label'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['consent_item_id', 'description', 'is_required', 'label'];

    /**
     * @param string $consentItemId The key to use in consentItemConsents.
     * @param list<string>|null $dataItems
     * @param bool $isRequired True when the consent cannot be recorded without this item granted. A marketing item is never required.
     */
    public function __construct(
        public string $consentItemId,
        public ?array $dataItems,
        public string $description,
        public bool $isRequired,
        public string $label,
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
            throw new \InvalidArgumentException('ConsentPointItem expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentPointItem needs the field ' . $key);
            }
        }
        return new self(
            consentItemId: $data['consent_item_id'],
            dataItems: $data['data_items'] ?? null,
            description: $data['description'],
            isRequired: $data['is_required'],
            label: $data['label'],
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'consent_item_id' => $this->consentItemId,
            'data_items' => $this->dataItems,
            'description' => $this->description,
            'is_required' => $this->isRequired,
            'label' => $this->label,
        ];
        return $out;
    }
}
