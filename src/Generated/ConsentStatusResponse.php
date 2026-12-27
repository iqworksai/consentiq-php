<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class ConsentStatusResponse
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['skip', 'success'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['skip', 'success'];

    /**
     * @param bool $skip True when the person already holds a current consent with every required item granted.
     * @param string|null $consentId Only when skip is true and the identity token verified.
     * @param string|null $redirectUrl Only when skip is true and the identity token verified.
     */
    public function __construct(
        public bool $skip,
        public bool $success,
        public ?string $consentId = null,
        public ?string $redirectUrl = null,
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
            throw new \InvalidArgumentException('ConsentStatusResponse expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentStatusResponse needs the field ' . $key);
            }
        }
        return new self(
            skip: $data['skip'],
            success: $data['success'],
            consentId: $data['consentId'] ?? null,
            redirectUrl: $data['redirectUrl'] ?? null,
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'skip' => $this->skip,
            'success' => $this->success,
        ];
        if ($this->consentId !== null) {
            $out['consentId'] = $this->consentId;
        }
        if ($this->redirectUrl !== null) {
            $out['redirectUrl'] = $this->redirectUrl;
        }
        return $out;
    }
}
