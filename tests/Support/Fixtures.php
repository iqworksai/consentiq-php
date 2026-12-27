<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests\Support;

final class Fixtures
{
    /** @return array<string, mixed> */
    public static function consentPoint(string $token): array
    {
        $item = ['consent_item_id' => 'i_1', 'label' => 'Orders', 'description' => 'd', 'data_items' => null, 'is_required' => true];
        return [
            'success' => true,
            'token' => $token,
            'mode' => 'api',
            'branding' => ['companyName' => 'Example'],
            'consentItems' => [$item],
            'consentVariant' => 'adult',
            'content' => [
                'consentItems' => [$item],
                'dpo' => [],
                'intro' => 'i',
                'personalData' => ['email'],
                'purposeText' => 'p',
                'rights' => ['access'],
                'statement' => null,
                'subtitle' => 's',
            ],
            'defaultLanguage' => 'en',
            'dir' => 'ltr',
            'identifierType' => 'email',
            'isRtl' => false,
            'lang' => 'en',
            'languages' => [['code' => 'en', 'isRtl' => false]],
            'recordRefusals' => true,
            'requireCaptcha' => false,
            'skipIfGranted' => true,
            'unknownFutureField' => 1,
        ];
    }

    /** @return array<string, mixed> */
    public static function capturedConsent(): array
    {
        return [
            'consentMethod' => 'api',
            'consentPageId' => 'cp_1',
            'consentedAt' => '2026-12-01T00:00:00.000Z',
            'decisions' => ['purposes' => [['consentItemId' => 'i_1', 'isRequired' => true, 'label' => 'Orders', 'status' => 'granted']]],
            'geoCountry' => null,
            'privacyNotice' => ['id' => 'n_1', 'version' => 3],
            'propertyKey' => 'pk',
            'regulationApplied' => 'DPDP',
        ];
    }
}
