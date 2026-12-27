<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class ConsentWebhookDecisions
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['categories', 'channels', 'purposes'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['categories', 'channels', 'purposes'];

    /**
     * @param list<ConsentWebhookCodeDecision> $categories
     * @param list<ConsentWebhookCodeDecision> $channels
     * @param list<ConsentWebhookPurposeDecision> $purposes
     * @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received.
     */
    public function __construct(
        public array $categories,
        public array $channels,
        public array $purposes,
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
            throw new \InvalidArgumentException('ConsentWebhookDecisions expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentWebhookDecisions needs the field ' . $key);
            }
        }
        return new self(
            categories: array_values(array_map(static fn ($v0) => ConsentWebhookCodeDecision::fromArray((array) $v0), $data['categories'])),
            channels: array_values(array_map(static fn ($v0) => ConsentWebhookCodeDecision::fromArray((array) $v0), $data['channels'])),
            purposes: array_values(array_map(static fn ($v0) => ConsentWebhookPurposeDecision::fromArray((array) $v0), $data['purposes'])),
            additionalProperties: array_diff_key($data, array_flip(['categories', 'channels', 'purposes'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'categories' => array_map(static fn ($v0) => $v0->toArray(), $this->categories),
            'channels' => array_map(static fn ($v0) => $v0->toArray(), $this->channels),
            'purposes' => array_map(static fn ($v0) => $v0->toArray(), $this->purposes),
        ];
        return $out + $this->additionalProperties;
    }
}
