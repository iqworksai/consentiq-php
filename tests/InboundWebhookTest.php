<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests;

use IQWorks\ConsentIQ\Generated\InboundDsrStatus;
use IQWorks\ConsentIQ\Generated\InboundIdentifier;
use IQWorks\ConsentIQ\Http\TransportException;
use IQWorks\ConsentIQ\InboundWebhook;
use IQWorks\ConsentIQ\Tests\Support\FakeTransport;
use IQWorks\ConsentIQ\Webhook;
use PHPUnit\Framework\TestCase;

final class InboundWebhookTest extends TestCase
{
    private const URL = 'https://consent.example.test/api/public/webhooks/in/endpoint-1';
    private const SECRET = 'whsec_inbound';

    private static function endpoint(FakeTransport $transport): InboundWebhook
    {
        return new InboundWebhook(self::URL, self::SECRET, baseDelayMs: 0, maxDelayMs: 0, transport: $transport);
    }

    public function testRefusesABadUrlOrAnEmptySecret(): void
    {
        foreach ([['ftp://x', 's'], [self::URL, '']] as [$url, $secret]) {
            try {
                new InboundWebhook($url, $secret);
                $this->fail('Accepted');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testSendsASignedConsentAssertedThatTheReceiverCanVerify(): void
    {
        $transport = new FakeTransport(FakeTransport::json(202, ['success' => true, 'event_id' => 'ev_1', 'status' => 'accepted']));
        $result = self::endpoint($transport)->assertConsent(
            new InboundIdentifier('email', 'person@example.com'),
            ['i_1' => true],
            eventId: 'crm-event-123',
            occurredAt: new \DateTimeImmutable('2026-12-01T10:00:00+05:30'),
        );

        $request = $transport->requests[0];
        $this->assertSame('POST', $request['method']);
        $this->assertSame(self::URL, $request['url']);
        $event = Webhook::verify((string) $request['body'], $request['headers'], self::SECRET)->toArray();
        $this->assertEquals([
            'event_id' => 'crm-event-123',
            'type' => 'consent.asserted',
            'identifier' => ['type' => 'email', 'value' => 'person@example.com'],
            'occurred_at' => '2026-12-01T04:30:00.000Z',
            'decisions' => ['i_1' => true],
        ], $event);
        $this->assertSame('crm-event-123', $result->eventId);
        $this->assertSame('ev_1', $result->id);
        $this->assertFalse($result->duplicate);
    }

    public function testGeneratesAnEventIdAndTimestampAndPassesAStringTimeThrough(): void
    {
        $transport = new FakeTransport(
            FakeTransport::json(200, ['success' => true, 'event_id' => 'ev_1', 'status' => 'applied']),
            FakeTransport::json(200, ['success' => true, 'event_id' => 'ev_2', 'status' => 'applied']),
        );
        $endpoint = self::endpoint($transport);
        $first = $endpoint->withdrawConsent(new InboundIdentifier('phone', '+919876543210'), ['i_1' => false]);
        $endpoint->withdrawConsent(new InboundIdentifier('phone', '+919876543210'), ['i_1' => false], occurredAt: '2026-01-01T00:00:00Z');

        $this->assertMatchesRegularExpression('/^[0-9a-f-]{36}$/D', $first->eventId);
        $this->assertSame($first->eventId, $transport->body(0)['event_id']);
        $this->assertSame('consent.withdrawn', $transport->body(0)['type']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\.\d{3}Z$/D', (string) $transport->body(0)['occurred_at']);
        $this->assertSame('2026-01-01T00:00:00Z', $transport->body(1)['occurred_at']);
    }

    public function testResendsTheSameEventIdWithAFreshSignatureAfterALostAnswer(): void
    {
        $transport = new FakeTransport(
            new TransportException('reset'),
            FakeTransport::json(200, ['success' => true, 'event_id' => 'ev_1', 'status' => 'applied']),
        );
        self::endpoint($transport)->assertConsent(new InboundIdentifier('email', 'a@b.co'), ['i_1' => true]);
        $this->assertCount(2, $transport->requests);
        $this->assertSame($transport->requests[0]['body'], $transport->requests[1]['body']);
        $this->assertArrayHasKey('X-IQWorks-Signature', $transport->requests[1]['headers']);
    }

    public function testUpdatesADsrStatusAndReportsADuplicate(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, ['success' => true, 'event_id' => 'ev_9', 'status' => 'ignored', 'duplicate' => true]));
        $result = self::endpoint($transport)->updateDsrStatus('DSR-0042', InboundDsrStatus::Completed, eventId: 'dsr-evt-1');

        $body = $transport->body(0);
        $this->assertSame('dsr.status_update', $body['type']);
        $this->assertSame('DSR-0042', $body['request_id']);
        $this->assertSame('Completed', $body['status']);
        $this->assertTrue($result->duplicate);
        $this->assertSame('ignored', $result->status);
    }
}
