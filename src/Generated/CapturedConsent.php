<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** What was recorded. Sent with a new save; an answer replayed for an Idempotency-Key leaves it out. */
final readonly class CapturedConsent
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['consentMethod', 'consentPageId', 'consentedAt', 'decisions', 'geoCountry', 'privacyNotice', 'propertyKey', 'regulationApplied'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['consentMethod', 'consentPageId', 'consentedAt', 'decisions', 'privacyNotice', 'propertyKey', 'regulationApplied'];

    public function __construct(
        public string $consentMethod,
        public string $consentPageId,
        public string $consentedAt,
        public CapturedConsentDecisions $decisions,
        public ?string $geoCountry,
        public CapturedConsentPrivacyNotice $privacyNotice,
        public string $propertyKey,
        public string $regulationApplied,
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
            throw new \InvalidArgumentException('CapturedConsent expects a JSON object');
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
                throw new \InvalidArgumentException('CapturedConsent needs the field ' . $key);
            }
        }
        return new self(
            consentMethod: $data['consentMethod'],
            consentPageId: $data['consentPageId'],
            consentedAt: $data['consentedAt'],
            decisions: CapturedConsentDecisions::fromArray((array) $data['decisions']),
            geoCountry: $data['geoCountry'] ?? null,
            privacyNotice: CapturedConsentPrivacyNotice::fromArray((array) $data['privacyNotice']),
            propertyKey: $data['propertyKey'],
            regulationApplied: $data['regulationApplied'],
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'consentMethod' => $this->consentMethod,
            'consentPageId' => $this->consentPageId,
            'consentedAt' => $this->consentedAt,
            'decisions' => $this->decisions->toArray(),
            'geoCountry' => $this->geoCountry,
            'privacyNotice' => $this->privacyNotice->toArray(),
            'propertyKey' => $this->propertyKey,
            'regulationApplied' => $this->regulationApplied,
        ];
        return $out;
    }
}
