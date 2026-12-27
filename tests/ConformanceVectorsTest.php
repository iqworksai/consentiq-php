<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests;

use IQWorks\ConsentIQ\Consents;
use IQWorks\ConsentIQ\Generated\Protocol;
use IQWorks\ConsentIQ\IdentityToken;
use IQWorks\ConsentIQ\Tests\Support\Vectors;
use IQWorks\ConsentIQ\Webhook;
use IQWorks\ConsentIQ\WebhookVerificationError;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Every case in the shared conformance vectors, each as its own test. */
final class ConformanceVectorsTest extends TestCase
{
    private const EXPECTED_COUNTS = [
        'identityToken.normalization' => 32,
        'identityToken.sign' => 4,
        'webhookSignature.sign' => 3,
        'webhookSignature.verify' => 56,
        'idempotencyKey.cases' => 19,
    ];

    /** @return array<string, array{array<string, mixed>}> */
    private static function cases(string $group, string $list): array
    {
        $vectors = Vectors::load();
        $groupData = $vectors[$group] ?? null;
        $cases = is_array($groupData) ? ($groupData[$list] ?? null) : null;
        if (!is_array($cases)) {
            throw new \RuntimeException("The vectors have no {$group}.{$list}");
        }
        if (count($cases) !== self::EXPECTED_COUNTS["{$group}.{$list}"]) {
            throw new \RuntimeException(sprintf('%s.%s has %d cases, expected %d', $group, $list, count($cases), self::EXPECTED_COUNTS["{$group}.{$list}"]));
        }
        $out = [];
        foreach (array_values($cases) as $i => $case) {
            if (!is_array($case)) {
                throw new \RuntimeException("{$group}.{$list}[{$i}] is not an object");
            }
            $id = is_string($case['id'] ?? null) ? $case['id'] : "#{$i} " . json_encode($case['key'] ?? null);
            $out[$id] = [$case];
        }
        return $out;
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function normalizationCases(): array
    {
        return self::cases('identityToken', 'normalization');
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function identitySignCases(): array
    {
        return self::cases('identityToken', 'sign');
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function webhookSignCases(): array
    {
        return self::cases('webhookSignature', 'sign');
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function webhookVerifyCases(): array
    {
        return self::cases('webhookSignature', 'verify');
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function idempotencyCases(): array
    {
        return self::cases('idempotencyKey', 'cases');
    }

    /** @param array<string, mixed> $case */
    #[DataProvider('normalizationCases')]
    public function testIdentifierNormalization(array $case): void
    {
        $expected = $case['expected'];
        try {
            $actual = IdentityToken::normalizeIdentifier((string) $case['input']);
        } catch (\InvalidArgumentException) {
            $this->assertTrue(
                $expected === null || ($case['sdkMayRefuse'] ?? false) === true,
                "Refused an identifier the server reads as {$this->show($expected)}",
            );
            return;
        }
        $this->assertNotNull($expected, "Returned {$actual} for an identifier the SDK must refuse");
        $this->assertSame($expected, $actual);
    }

    /** @param array<string, mixed> $case */
    #[DataProvider('identitySignCases')]
    public function testIdentityTokenSigning(array $case): void
    {
        $this->assertSame(
            $case['expected'],
            IdentityToken::sign(
                (string) $case['identifier'],
                (string) $case['consentPointToken'],
                (string) $case['secret'],
                (int) $case['ttlSeconds'],
                (int) $case['now'],
            ),
        );
    }

    /** @param array<string, mixed> $case */
    #[DataProvider('webhookSignCases')]
    public function testWebhookSigning(array $case): void
    {
        $this->assertSame(
            $case['expected'],
            Webhook::sign((string) $case['body'], (string) $case['secret'], (int) $case['timestamp']),
        );
    }

    /** @param array<string, mixed> $case */
    #[DataProvider('webhookVerifyCases')]
    public function testWebhookVerification(array $case): void
    {
        $headers = $case['headers'];
        if (!is_array($headers)) {
            throw new \RuntimeException('headers must be an object');
        }
        try {
            $event = Webhook::verify((string) $case['body'], $headers, (string) $case['secret'], now: (int) $case['now']);
            $outcome = 'ok';
            $this->assertNotSame('', $event->type);
        } catch (WebhookVerificationError $e) {
            $outcome = $e->reason->value;
        }
        $this->assertSame($case['expected'], $outcome);
    }

    /** @param array<string, mixed> $case */
    #[DataProvider('idempotencyCases')]
    public function testIdempotencyKeyValidity(array $case): void
    {
        $this->assertSame($case['valid'], Consents::isValidIdempotencyKey((string) $case['key']));
    }

    public function testTheVectorsDescribeTheSameProtocolAsTheGeneratedLayer(): void
    {
        $vectors = Vectors::load();
        $this->assertSame(1, $vectors['version']);
        $this->assertSame(Protocol::IDENTITY_TOKEN_TTL_SECONDS_MAX, $vectors['identityToken']['maxTtlSeconds']);
        $this->assertSame(strtolower(Protocol::SIGNATURE_HEADER), $vectors['webhookSignature']['header']);
        $this->assertSame(Protocol::SIGNATURE_TOLERANCE_SECONDS, $vectors['webhookSignature']['toleranceSeconds']);
        $this->assertSame(Protocol::IDEMPOTENCY_HEADER, $vectors['idempotencyKey']['header']);
        $this->assertSame(Protocol::IDEMPOTENCY_KEY_PATTERN_ECMA, $vectors['idempotencyKey']['pattern']);
    }

    private function show(mixed $value): string
    {
        return $value === null ? 'null' : (string) json_encode($value);
    }
}
