<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** Fields not named here are also sent; a client must ignore what it does not know. */
final readonly class ConsentPoint
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['branding', 'consentItems', 'consentVariant', 'content', 'defaultLanguage', 'dir', 'identifierType', 'isRtl', 'lang', 'languages', 'mode', 'recordRefusals', 'requireCaptcha', 'skipIfGranted', 'success', 'token'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['branding', 'consentItems', 'consentVariant', 'content', 'defaultLanguage', 'dir', 'identifierType', 'isRtl', 'lang', 'languages', 'mode', 'recordRefusals', 'requireCaptcha', 'skipIfGranted', 'success', 'token'];

    /**
     * @param list<ConsentPointItem> $consentItems The same as content.consentItems.
     * @param string $identifierType Which identifier collect needs for this page.
     * @param string $lang The language this answer is in.
     * @param list<ConsentPointLanguage> $languages
     * @param bool $recordRefusals Whether collect accepts refusal: true.
     * @param bool $skipIfGranted Whether consent-status answers a caller without an identity token.
     * @param array<string, string>|null $childrenStatementByLang
     * @param string|null $defaultCountry The caller's country, when it could be worked out.
     * @param array<string, string>|null $disabledStatementByLang
     * @param array<string, string>|null $noticeByLang
     * @param list<array<string, mixed>>|null $purposes Deprecated: kept for older clients. Older name for consentItems, with purpose_id for consent_item_id. Use consentItems.
     * @param array<string, string>|null $statementByLang
     * @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received.
     */
    public function __construct(
        public ConsentPointBranding $branding,
        public array $consentItems,
        public string $consentVariant,
        public ConsentPointContent $content,
        public string $defaultLanguage,
        public string $dir,
        public string $identifierType,
        public bool $isRtl,
        public string $lang,
        public array $languages,
        public string $mode,
        public bool $recordRefusals,
        public bool $requireCaptcha,
        public bool $skipIfGranted,
        public bool $success,
        public string $token,
        public ?array $childrenStatementByLang = null,
        public ?string $defaultCountry = null,
        public ?array $disabledStatementByLang = null,
        public ?string $fiduciaryLabel = null,
        public ?bool $guardianVerificationStrict = null,
        public ?bool $identityVerificationEnabled = null,
        public ?bool $kiosk = null,
        public ?string $minKioskVersion = null,
        public ?array $noticeByLang = null,
        public ?string $noticeUrl = null,
        public ?string $preferenceCenterUrl = null,
        public ?array $purposes = null,
        public ?bool $readAloud = null,
        public ?string $regulationLabel = null,
        public ?array $statementByLang = null,
        public ?string $turnstileSiteKey = null,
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
            throw new \InvalidArgumentException('ConsentPoint expects a JSON object');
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
                throw new \InvalidArgumentException('ConsentPoint needs the field ' . $key);
            }
        }
        return new self(
            branding: ConsentPointBranding::fromArray((array) $data['branding']),
            consentItems: array_values(array_map(static fn ($v0) => ConsentPointItem::fromArray((array) $v0), $data['consentItems'])),
            consentVariant: $data['consentVariant'],
            content: ConsentPointContent::fromArray((array) $data['content']),
            defaultLanguage: $data['defaultLanguage'],
            dir: $data['dir'],
            identifierType: $data['identifierType'],
            isRtl: $data['isRtl'],
            lang: $data['lang'],
            languages: array_values(array_map(static fn ($v0) => ConsentPointLanguage::fromArray((array) $v0), $data['languages'])),
            mode: $data['mode'],
            recordRefusals: $data['recordRefusals'],
            requireCaptcha: $data['requireCaptcha'],
            skipIfGranted: $data['skipIfGranted'],
            success: $data['success'],
            token: $data['token'],
            childrenStatementByLang: isset($data['childrenStatementByLang']) ? (array) $data['childrenStatementByLang'] : null,
            defaultCountry: $data['defaultCountry'] ?? null,
            disabledStatementByLang: isset($data['disabledStatementByLang']) ? (array) $data['disabledStatementByLang'] : null,
            fiduciaryLabel: $data['fiduciaryLabel'] ?? null,
            guardianVerificationStrict: $data['guardianVerificationStrict'] ?? null,
            identityVerificationEnabled: $data['identityVerificationEnabled'] ?? null,
            kiosk: $data['kiosk'] ?? null,
            minKioskVersion: $data['minKioskVersion'] ?? null,
            noticeByLang: isset($data['noticeByLang']) ? (array) $data['noticeByLang'] : null,
            noticeUrl: $data['noticeUrl'] ?? null,
            preferenceCenterUrl: $data['preferenceCenterUrl'] ?? null,
            purposes: $data['purposes'] ?? null,
            readAloud: $data['readAloud'] ?? null,
            regulationLabel: $data['regulationLabel'] ?? null,
            statementByLang: isset($data['statementByLang']) ? (array) $data['statementByLang'] : null,
            turnstileSiteKey: $data['turnstileSiteKey'] ?? null,
            additionalProperties: array_diff_key($data, array_flip(['branding', 'consentItems', 'consentVariant', 'content', 'defaultLanguage', 'dir', 'identifierType', 'isRtl', 'lang', 'languages', 'mode', 'recordRefusals', 'requireCaptcha', 'skipIfGranted', 'success', 'token', 'childrenStatementByLang', 'defaultCountry', 'disabledStatementByLang', 'fiduciaryLabel', 'guardianVerificationStrict', 'identityVerificationEnabled', 'kiosk', 'minKioskVersion', 'noticeByLang', 'noticeUrl', 'preferenceCenterUrl', 'purposes', 'readAloud', 'regulationLabel', 'statementByLang', 'turnstileSiteKey'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'branding' => $this->branding->toArray(),
            'consentItems' => array_map(static fn ($v0) => $v0->toArray(), $this->consentItems),
            'consentVariant' => $this->consentVariant,
            'content' => $this->content->toArray(),
            'defaultLanguage' => $this->defaultLanguage,
            'dir' => $this->dir,
            'identifierType' => $this->identifierType,
            'isRtl' => $this->isRtl,
            'lang' => $this->lang,
            'languages' => array_map(static fn ($v0) => $v0->toArray(), $this->languages),
            'mode' => $this->mode,
            'recordRefusals' => $this->recordRefusals,
            'requireCaptcha' => $this->requireCaptcha,
            'skipIfGranted' => $this->skipIfGranted,
            'success' => $this->success,
            'token' => $this->token,
        ];
        if ($this->childrenStatementByLang !== null) {
            $out['childrenStatementByLang'] = (object) $this->childrenStatementByLang;
        }
        if ($this->defaultCountry !== null) {
            $out['defaultCountry'] = $this->defaultCountry;
        }
        if ($this->disabledStatementByLang !== null) {
            $out['disabledStatementByLang'] = (object) $this->disabledStatementByLang;
        }
        if ($this->fiduciaryLabel !== null) {
            $out['fiduciaryLabel'] = $this->fiduciaryLabel;
        }
        if ($this->guardianVerificationStrict !== null) {
            $out['guardianVerificationStrict'] = $this->guardianVerificationStrict;
        }
        if ($this->identityVerificationEnabled !== null) {
            $out['identityVerificationEnabled'] = $this->identityVerificationEnabled;
        }
        if ($this->kiosk !== null) {
            $out['kiosk'] = $this->kiosk;
        }
        if ($this->minKioskVersion !== null) {
            $out['minKioskVersion'] = $this->minKioskVersion;
        }
        if ($this->noticeByLang !== null) {
            $out['noticeByLang'] = (object) $this->noticeByLang;
        }
        if ($this->noticeUrl !== null) {
            $out['noticeUrl'] = $this->noticeUrl;
        }
        if ($this->preferenceCenterUrl !== null) {
            $out['preferenceCenterUrl'] = $this->preferenceCenterUrl;
        }
        if ($this->purposes !== null) {
            $out['purposes'] = $this->purposes;
        }
        if ($this->readAloud !== null) {
            $out['readAloud'] = $this->readAloud;
        }
        if ($this->regulationLabel !== null) {
            $out['regulationLabel'] = $this->regulationLabel;
        }
        if ($this->statementByLang !== null) {
            $out['statementByLang'] = (object) $this->statementByLang;
        }
        if ($this->turnstileSiteKey !== null) {
            $out['turnstileSiteKey'] = $this->turnstileSiteKey;
        }
        return $out + $this->additionalProperties;
    }
}
