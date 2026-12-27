<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** The data of a consent.* webhook. Data-blind: identifiers arrive only as hashes. */
final readonly class ConsentWebhookData
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['audit_log_id', 'change_source', 'changed', 'consent_method', 'consent_page_id', 'consent_record_id', 'consented_at', 'cookie_notice', 'decisions', 'expires_at', 'first_consented_at', 'geo_country', 'privacy_notice', 'proof', 'property_id', 'property_key', 'regulation_applied', 'subject_email_hash', 'subject_id', 'subject_phone_hash', 'subject_type', 'supersedes_record_id'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['audit_log_id', 'changed', 'consent_record_id', 'consented_at', 'decisions', 'proof', 'property_id', 'property_key', 'subject_id'];

    /**
     * @param ConsentWebhookNotice|null $cookieNotice The cookie notice version the person saw.
     * @param ConsentWebhookNotice|null $privacyNotice The privacy notice version the person saw.
     * @param string $propertyKey The property's public key.
     * @param string $subjectId The pseudonymous subject key.
     * @param string|null $supersedesRecordId The record this one replaced, on consent.updated and consent.withdrawn.
     * @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received.
     */
    public function __construct(
        public string $auditLogId,
        public ?string $changeSource,
        public ConsentWebhookChanges $changed,
        public ?string $consentMethod,
        public ?string $consentPageId,
        public string $consentRecordId,
        public string $consentedAt,
        public ?ConsentWebhookNotice $cookieNotice,
        public ConsentWebhookDecisions $decisions,
        public ?string $expiresAt,
        public ?string $firstConsentedAt,
        public ?string $geoCountry,
        public ?ConsentWebhookNotice $privacyNotice,
        public ConsentWebhookProof $proof,
        public string $propertyId,
        public string $propertyKey,
        public ?string $regulationApplied,
        public ?string $subjectEmailHash,
        public string $subjectId,
        public ?string $subjectPhoneHash,
        public ?string $subjectType,
        public ?string $supersedesRecordId,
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
            throw new \InvalidArgumentException('ConsentWebhookData expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentWebhookData needs the field ' . $key);
            }
        }
        return new self(
            auditLogId: $data['audit_log_id'],
            changeSource: $data['change_source'] ?? null,
            changed: ConsentWebhookChanges::fromArray((array) $data['changed']),
            consentMethod: $data['consent_method'] ?? null,
            consentPageId: $data['consent_page_id'] ?? null,
            consentRecordId: $data['consent_record_id'],
            consentedAt: $data['consented_at'],
            cookieNotice: isset($data['cookie_notice']) ? ConsentWebhookNotice::fromArray((array) $data['cookie_notice']) : null,
            decisions: ConsentWebhookDecisions::fromArray((array) $data['decisions']),
            expiresAt: $data['expires_at'] ?? null,
            firstConsentedAt: $data['first_consented_at'] ?? null,
            geoCountry: $data['geo_country'] ?? null,
            privacyNotice: isset($data['privacy_notice']) ? ConsentWebhookNotice::fromArray((array) $data['privacy_notice']) : null,
            proof: ConsentWebhookProof::fromArray((array) $data['proof']),
            propertyId: $data['property_id'],
            propertyKey: $data['property_key'],
            regulationApplied: $data['regulation_applied'] ?? null,
            subjectEmailHash: $data['subject_email_hash'] ?? null,
            subjectId: $data['subject_id'],
            subjectPhoneHash: $data['subject_phone_hash'] ?? null,
            subjectType: $data['subject_type'] ?? null,
            supersedesRecordId: $data['supersedes_record_id'] ?? null,
            additionalProperties: array_diff_key($data, array_flip(['audit_log_id', 'change_source', 'changed', 'consent_method', 'consent_page_id', 'consent_record_id', 'consented_at', 'cookie_notice', 'decisions', 'expires_at', 'first_consented_at', 'geo_country', 'privacy_notice', 'proof', 'property_id', 'property_key', 'regulation_applied', 'subject_email_hash', 'subject_id', 'subject_phone_hash', 'subject_type', 'supersedes_record_id'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'audit_log_id' => $this->auditLogId,
            'change_source' => $this->changeSource,
            'changed' => $this->changed->toArray(),
            'consent_method' => $this->consentMethod,
            'consent_page_id' => $this->consentPageId,
            'consent_record_id' => $this->consentRecordId,
            'consented_at' => $this->consentedAt,
            'cookie_notice' => $this->cookieNotice === null ? null : $this->cookieNotice->toArray(),
            'decisions' => $this->decisions->toArray(),
            'expires_at' => $this->expiresAt,
            'first_consented_at' => $this->firstConsentedAt,
            'geo_country' => $this->geoCountry,
            'privacy_notice' => $this->privacyNotice === null ? null : $this->privacyNotice->toArray(),
            'proof' => $this->proof->toArray(),
            'property_id' => $this->propertyId,
            'property_key' => $this->propertyKey,
            'regulation_applied' => $this->regulationApplied,
            'subject_email_hash' => $this->subjectEmailHash,
            'subject_id' => $this->subjectId,
            'subject_phone_hash' => $this->subjectPhoneHash,
            'subject_type' => $this->subjectType,
            'supersedes_record_id' => $this->supersedesRecordId,
        ];
        return $out + $this->additionalProperties;
    }
}
