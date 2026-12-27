<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class ConsentStatusRequest
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['token'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['token'];

    /**
     * @param string $token The consent point token of the consent page.
     * @param string|null $captchaToken Browser callers without an identityToken, after a 428.
     * @param string|null $email Accepted in place of identifier on an email page.
     * @param string|null $identifier The person's email or phone number, whichever the consent page identifies people by. A server sends a phone number in E.164 form.
     * @param string|null $identityToken A v2 identity token for this identifier and consent point. Required from a server.
     * @param string|null $phone Accepted in place of identifier on a phone page.
     * @param string|null $phoneCountry Two-letter country code for a phone number sent without its country code.
     * @param string|null $redirect Which of the consent page's redirects to return as redirectUrl. Used only when the identity token verifies.
     */
    public function __construct(
        public string $token,
        public ?string $captchaToken = null,
        public ?string $email = null,
        public ?string $identifier = null,
        public ?string $identityToken = null,
        public ?string $phone = null,
        public ?string $phoneCountry = null,
        public ?string $redirect = null,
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
            throw new \InvalidArgumentException('ConsentStatusRequest expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentStatusRequest needs the field ' . $key);
            }
        }
        return new self(
            token: $data['token'],
            captchaToken: $data['captchaToken'] ?? null,
            email: $data['email'] ?? null,
            identifier: $data['identifier'] ?? null,
            identityToken: $data['identityToken'] ?? null,
            phone: $data['phone'] ?? null,
            phoneCountry: $data['phoneCountry'] ?? null,
            redirect: $data['redirect'] ?? null,
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'token' => $this->token,
        ];
        if ($this->captchaToken !== null) {
            $out['captchaToken'] = $this->captchaToken;
        }
        if ($this->email !== null) {
            $out['email'] = $this->email;
        }
        if ($this->identifier !== null) {
            $out['identifier'] = $this->identifier;
        }
        if ($this->identityToken !== null) {
            $out['identityToken'] = $this->identityToken;
        }
        if ($this->phone !== null) {
            $out['phone'] = $this->phone;
        }
        if ($this->phoneCountry !== null) {
            $out['phoneCountry'] = $this->phoneCountry;
        }
        if ($this->redirect !== null) {
            $out['redirect'] = $this->redirect;
        }
        return $out;
    }
}
