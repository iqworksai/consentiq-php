<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class WebhookTestData
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['message', 'test'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['message', 'test'];

    /** @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received. */
    public function __construct(
        public string $message,
        public bool $test,
        public ?string $consentMethod = null,
        public ?string $consentRecordId = null,
        public ?string $geoCountry = null,
        public ?string $regulationApplied = null,
        public ?string $subjectEmailHash = null,
        public ?string $subjectId = null,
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
            throw new \InvalidArgumentException('WebhookTestData expects a JSON object');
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
                throw new \InvalidArgumentException('WebhookTestData needs the field ' . $key);
            }
        }
        return new self(
            message: $data['message'],
            test: $data['test'],
            consentMethod: $data['consent_method'] ?? null,
            consentRecordId: $data['consent_record_id'] ?? null,
            geoCountry: $data['geo_country'] ?? null,
            regulationApplied: $data['regulation_applied'] ?? null,
            subjectEmailHash: $data['subject_email_hash'] ?? null,
            subjectId: $data['subject_id'] ?? null,
            additionalProperties: array_diff_key($data, array_flip(['message', 'test', 'consent_method', 'consent_record_id', 'geo_country', 'regulation_applied', 'subject_email_hash', 'subject_id'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'message' => $this->message,
            'test' => $this->test,
        ];
        if ($this->consentMethod !== null) {
            $out['consent_method'] = $this->consentMethod;
        }
        if ($this->consentRecordId !== null) {
            $out['consent_record_id'] = $this->consentRecordId;
        }
        if ($this->geoCountry !== null) {
            $out['geo_country'] = $this->geoCountry;
        }
        if ($this->regulationApplied !== null) {
            $out['regulation_applied'] = $this->regulationApplied;
        }
        if ($this->subjectEmailHash !== null) {
            $out['subject_email_hash'] = $this->subjectEmailHash;
        }
        if ($this->subjectId !== null) {
            $out['subject_id'] = $this->subjectId;
        }
        return $out + $this->additionalProperties;
    }
}
