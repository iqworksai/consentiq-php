<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class CollectRequest
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['mode', 'token'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['mode', 'token'];

    /**
     * @param string $mode Server calls use api.
     * @param string $token The consent point token of the consent page.
     * @param string|null $channel Where the person agreed. Shown on the record. Requires an API key.
     * @param array<string, bool>|null $consentItemConsents Consent item ID to granted (true) or declined (false). Required unless refusal is true.
     * @param string|null $email Required when the consent page identifies people by email.
     * @param string|null $evidenceRef Call ID, recording reference or conversation ID that proves the person agreed. Requires an API key.
     * @param string|null $identityToken A v2 identity token for this person and consent page, signed with the property's identity secret: v2.<expiry unix seconds>.<hex HMAC-SHA512 of "<identifier>:<consent point token>:<expiry>">, expiring 1 to 3600 seconds from now. The record then shows the identity as verified by your organization. Required when the property requires a verified identity; a token that does not verify is refused, never ignored.
     * @param string|null $lang Language code the notice was presented in.
     * @param string|null $phone Caller number in E.164 form, for example +919876543210. Send phone or email, whichever the consent page identifies people by.
     * @param string|null $phoneCountry Two-letter country code, for example IN, for a phone number sent without its country code. Without it, your organization's country is used.
     * @param bool|null $refusal Record an all-declined decision.
     */
    public function __construct(
        public string $mode,
        public string $token,
        public ?string $channel = null,
        public ?array $consentItemConsents = null,
        public ?string $email = null,
        public ?string $evidenceRef = null,
        public ?string $identityToken = null,
        public ?string $lang = null,
        public ?string $phone = null,
        public ?string $phoneCountry = null,
        public ?bool $refusal = null,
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
            throw new \InvalidArgumentException('CollectRequest expects a JSON object');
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
                throw new \InvalidArgumentException('CollectRequest needs the field ' . $key);
            }
        }
        return new self(
            mode: $data['mode'],
            token: $data['token'],
            channel: $data['channel'] ?? null,
            consentItemConsents: isset($data['consentItemConsents']) ? (array) $data['consentItemConsents'] : null,
            email: $data['email'] ?? null,
            evidenceRef: $data['evidenceRef'] ?? null,
            identityToken: $data['identityToken'] ?? null,
            lang: $data['lang'] ?? null,
            phone: $data['phone'] ?? null,
            phoneCountry: $data['phoneCountry'] ?? null,
            refusal: $data['refusal'] ?? null,
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'mode' => $this->mode,
            'token' => $this->token,
        ];
        if ($this->channel !== null) {
            $out['channel'] = $this->channel;
        }
        if ($this->consentItemConsents !== null) {
            $out['consentItemConsents'] = (object) $this->consentItemConsents;
        }
        if ($this->email !== null) {
            $out['email'] = $this->email;
        }
        if ($this->evidenceRef !== null) {
            $out['evidenceRef'] = $this->evidenceRef;
        }
        if ($this->identityToken !== null) {
            $out['identityToken'] = $this->identityToken;
        }
        if ($this->lang !== null) {
            $out['lang'] = $this->lang;
        }
        if ($this->phone !== null) {
            $out['phone'] = $this->phone;
        }
        if ($this->phoneCountry !== null) {
            $out['phoneCountry'] = $this->phoneCountry;
        }
        if ($this->refusal !== null) {
            $out['refusal'] = $this->refusal;
        }
        return $out;
    }
}
