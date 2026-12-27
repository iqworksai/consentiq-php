<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests;

use IQWorks\ConsentIQ\Consents;
use IQWorks\ConsentIQ\Generated\WebhookTestEvent;
use IQWorks\ConsentIQ\Generated\WebhookVerificationFailure;
use IQWorks\ConsentIQ\IdentityToken;
use IQWorks\ConsentIQ\VerifiedWebhook;
use IQWorks\ConsentIQ\Webhook;
use IQWorks\ConsentIQ\WebhookVerificationError;
use PHPUnit\Framework\TestCase;

final class IdentityAndWebhookTest extends TestCase
{
    private const SECRET = 'whsec_unit';
    private const BODY = '{"id":"evt_1","type":"consent.created","data":{}}';

    public function testIdentityTokenIsV2ExpiryAndHmacSha512(): void
    {
        $token = IdentityToken::sign('A@B.co', 'cp', 'cid_s', 60, 1000);
        $this->assertSame('v2.1060.' . hash_hmac('sha512', 'a@b.co:cp:1060', 'cid_s'), $token);
    }

    public function testIdentityTokenDefaultsToTheClockAndTenMinutes(): void
    {
        $exp = (int) explode('.', IdentityToken::sign('a@b.co', 'cp', 'cid_s'))[1];
        $this->assertEqualsWithDelta(time() + 600, $exp, 2);
    }

    public function testIdentityTokenRefusesAnEmptySecretAndATtlOutsideTheWindow(): void
    {
        foreach ([['', 600], ['s', 0], ['s', 3601]] as [$secret, $ttl]) {
            try {
                IdentityToken::sign('a@b.co', 'cp', $secret, $ttl);
                $this->fail("Accepted secret '{$secret}' with ttl {$ttl}");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testRefusesAnIdempotencyKeyWithATrailingNewline(): void
    {
        $this->assertTrue(Consents::isValidIdempotencyKey('order-12345678'));
        $this->assertFalse(Consents::isValidIdempotencyKey("order-12345678\n"));
    }

    public function testRefusesAnOverlongEmail(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        IdentityToken::normalizeIdentifier(str_repeat('a', 250) . '@b.co');
    }

    public function testSignedWebhooksVerifyFromHeaderArraysServerVarsOrTheBareValue(): void
    {
        $header = Webhook::sign(self::BODY, self::SECRET, 1000);
        $shapes = [
            ['X-IQWorks-Signature' => $header],
            ['x-iqworks-signature' => [$header, 'ignored']],
            ['HTTP_X_IQWORKS_SIGNATURE' => $header],
            $header,
        ];
        foreach ($shapes as $headers) {
            $event = Webhook::verify(self::BODY, $headers, self::SECRET, now: 1000);
            $this->assertSame('evt_1', $event->id);
        }
    }

    public function testVerifiesAgainstTheRealClockByDefault(): void
    {
        $this->assertSame('consent.created', Webhook::verify(self::BODY, Webhook::sign(self::BODY, self::SECRET), self::SECRET)->type);
    }

    public function testHonorsACustomTolerance(): void
    {
        $header = Webhook::sign(self::BODY, self::SECRET, 1000);
        try {
            Webhook::verify(self::BODY, $header, self::SECRET, toleranceSeconds: 10, now: 1011);
            $this->fail('Accepted a stale signature');
        } catch (WebhookVerificationError $e) {
            $this->assertSame(WebhookVerificationFailure::TimestampOutOfTolerance, $e->reason);
        }
    }

    public function testRefusesAnEmptySecretSoAForgedSignatureMadeWithAnEmptyKeyCannotPass(): void
    {
        $forged = 't=1000,v1=' . hash_hmac('sha256', '1000.' . self::BODY, '');
        foreach ([static fn () => Webhook::verify(self::BODY, $forged, '', now: 1000), static fn () => Webhook::sign(self::BODY, '')] as $call) {
            try {
                $call();
                $this->fail('An empty secret was accepted');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testRejectsANullHeader(): void
    {
        try {
            Webhook::verify(self::BODY, null, self::SECRET);
            $this->fail('No error');
        } catch (WebhookVerificationError $e) {
            $this->assertSame('missing_signature', $e->reason->value);
        }
    }

    private static function verified(string $body): VerifiedWebhook
    {
        return Webhook::verify($body, Webhook::sign($body, self::SECRET, 1000), self::SECRET, now: 1000);
    }

    public function testTellsEventKindsApartAndReturnsNullFromAMismatchedAccessor(): void
    {
        $consent = self::verified(self::BODY);
        $this->assertTrue($consent->isConsentEvent());
        $this->assertFalse($consent->isDsrEvent());
        $this->assertFalse($consent->isTestEvent());
        $this->assertNull($consent->dsrEvent());
        $this->assertNull($consent->testEvent());
        $this->assertSame(['id' => 'evt_1', 'type' => 'consent.created', 'data' => []], $consent->toArray());

        $dsr = self::verified('{"id":"evt_2","type":"dsr.overdue"}');
        $this->assertTrue($dsr->isDsrEvent());
        $this->assertNull($dsr->consentEvent());

        $unknown = self::verified('{"type":"consent.future_kind"}');
        $this->assertNull($unknown->id);
        $this->assertNull($unknown->typedEvent());
    }

    public function testReadsTheTestEventAsItsModel(): void
    {
        $body = '{"id":"evt_t","type":"webhook.test","version":"2026-09-10","occurred_at":"2026-12-01T00:00:00Z","sent_at":"2026-12-01T00:00:01Z",'
            . '"organization_id":"org_1","source":"iqworks","delivery":{"id":"d_1","subscription_id":"s_1"},"data":{"message":"hello","test":true},"extra":{}}';
        $hook = self::verified($body);
        $this->assertTrue($hook->isTestEvent());
        $event = $hook->testEvent();
        $this->assertNotNull($event);
        $this->assertSame('hello', $event->data->message);
        $this->assertInstanceOf(WebhookTestEvent::class, $hook->typedEvent());
        $this->assertSame('org_1', $hook->envelope()->organizationId);
    }

    public function testAMatchingTypeWithoutItsRequiredFieldsThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        self::verified(self::BODY)->consentEvent();
    }

    public function testRefusesANegativeTolerance(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        Webhook::verify(self::BODY, Webhook::sign(self::BODY, self::SECRET), self::SECRET, toleranceSeconds: -1);
    }
}
