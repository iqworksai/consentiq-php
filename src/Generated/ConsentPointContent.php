<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

final readonly class ConsentPointContent
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['consentItems', 'dpo', 'intro', 'personalData', 'purposeText', 'rights', 'statement', 'subtitle'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['consentItems', 'dpo', 'intro', 'personalData', 'purposeText', 'rights', 'subtitle'];

    /**
     * @param list<ConsentPointItem> $consentItems
     * @param list<string> $personalData
     * @param list<string> $rights
     * @param array<string, mixed>|null $contact
     * @param array<string, mixed>|null $customTags
     * @param array<string, mixed>|null $ui
     * @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received.
     */
    public function __construct(
        public array $consentItems,
        public ConsentPointContentDpo $dpo,
        public string $intro,
        public array $personalData,
        public string $purposeText,
        public array $rights,
        public ?string $statement,
        public string $subtitle,
        public ?string $childrenStatement = null,
        public ?array $contact = null,
        public ?array $customTags = null,
        public ?string $retentionText = null,
        public ?array $ui = null,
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
            throw new \InvalidArgumentException('ConsentPointContent expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentPointContent needs the field ' . $key);
            }
        }
        return new self(
            consentItems: array_values(array_map(static fn ($v0) => ConsentPointItem::fromArray((array) $v0), $data['consentItems'])),
            dpo: ConsentPointContentDpo::fromArray((array) $data['dpo']),
            intro: $data['intro'],
            personalData: $data['personalData'],
            purposeText: $data['purposeText'],
            rights: $data['rights'],
            statement: $data['statement'] ?? null,
            subtitle: $data['subtitle'],
            childrenStatement: $data['childrenStatement'] ?? null,
            contact: isset($data['contact']) ? (array) $data['contact'] : null,
            customTags: isset($data['customTags']) ? (array) $data['customTags'] : null,
            retentionText: $data['retentionText'] ?? null,
            ui: isset($data['ui']) ? (array) $data['ui'] : null,
            additionalProperties: array_diff_key($data, array_flip(['consentItems', 'dpo', 'intro', 'personalData', 'purposeText', 'rights', 'statement', 'subtitle', 'childrenStatement', 'contact', 'customTags', 'retentionText', 'ui'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'consentItems' => array_map(static fn ($v0) => $v0->toArray(), $this->consentItems),
            'dpo' => $this->dpo->toArray(),
            'intro' => $this->intro,
            'personalData' => $this->personalData,
            'purposeText' => $this->purposeText,
            'rights' => $this->rights,
            'statement' => $this->statement,
            'subtitle' => $this->subtitle,
        ];
        if ($this->childrenStatement !== null) {
            $out['childrenStatement'] = $this->childrenStatement;
        }
        if ($this->contact !== null) {
            $out['contact'] = (object) $this->contact;
        }
        if ($this->customTags !== null) {
            $out['customTags'] = (object) $this->customTags;
        }
        if ($this->retentionText !== null) {
            $out['retentionText'] = $this->retentionText;
        }
        if ($this->ui !== null) {
            $out['ui'] = (object) $this->ui;
        }
        return $out + $this->additionalProperties;
    }
}
