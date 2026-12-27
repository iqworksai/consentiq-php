<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests;

use IQWorks\ConsentIQ\ConsentIQ;
use IQWorks\ConsentIQ\ConsentIQError;
use IQWorks\ConsentIQ\Generated\ConflictCode;
use IQWorks\ConsentIQ\Generated\ErrorCode;
use IQWorks\ConsentIQ\Generated\InboundIdentifier;
use IQWorks\ConsentIQ\Generated\ServerChannel;
use IQWorks\ConsentIQ\Http\TransportException;
use IQWorks\ConsentIQ\Http\TransportResponse;
use IQWorks\ConsentIQ\IdentityToken;
use IQWorks\ConsentIQ\Tests\Support\FakeTransport;
use IQWorks\ConsentIQ\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    private const BASE = 'https://consent.example.test';
    private const TOKEN = '7d0f3c1e-2b4a-4c8e-9f61-0a1b2c3d4e5f';
    private const SAVED = ['success' => true, 'consentId' => 'c_1', 'proofHash' => 'h_1'];

    private static function client(FakeTransport $transport, ?string $identitySecret = null, ?string $apiKey = 'iqk_test'): ConsentIQ
    {
        return new ConsentIQ(
            self::BASE . '//',
            apiKey: $apiKey,
            identitySecret: $identitySecret,
            baseDelayMs: 0,
            maxDelayMs: 0,
            transport: $transport,
        );
    }

    public function testRequiresAnHttpBaseUrl(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ConsentIQ('consent.example.test');
    }

    public function testRefusesAnEmptyApiKeyOrIdentitySecret(): void
    {
        foreach ([['apiKey' => ''], ['identitySecret' => '']] as $args) {
            try {
                new ConsentIQ(self::BASE, ...$args);
                $this->fail('An empty secret was accepted');
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString('empty', $e->getMessage());
            }
        }
    }

    public function testRefusesALineBreakInTheApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new ConsentIQ(self::BASE, apiKey: "iqk_test\r\nX-Injected: 1");
    }

    public function testKeepsTheKeyAndSecretsOutOfDebugOutputAndStackTraces(): void
    {
        $client = new ConsentIQ(self::BASE, apiKey: 'iqk_hidden_key', identitySecret: 'cid_hidden_secret', transport: new FakeTransport());
        $endpoint = $client->inboundWebhook('https://consent.example.test/in', 'whsec_hidden_secret');
        $dump = print_r($client, true) . print_r($endpoint, true);
        ob_start();
        var_dump($client, $endpoint);
        $dump .= (string) ob_get_clean();
        try {
            new ConsentIQ('not a url', apiKey: 'iqk_hidden_key');
        } catch (\InvalidArgumentException $e) {
            $dump .= print_r($e->getTrace(), true) . $e->getTraceAsString();
        }
        $this->assertStringNotContainsString('hidden', $dump);
        $this->assertStringContainsString('[redacted]', $dump);
    }

    public function testRefusesSerializationAndKeepsSecretsOutOfVarExport(): void
    {
        $client = new ConsentIQ(self::BASE, apiKey: 'iqk_hidden_key', identitySecret: 'cid_hidden_secret', transport: new FakeTransport());
        $endpoint = $client->inboundWebhook('https://consent.example.test/in', 'whsec_hidden_secret');
        foreach ([$client, $client->consents, $client->consentPoints, $endpoint] as $object) {
            try {
                serialize($object);
                $this->fail('Serialized ' . $object::class);
            } catch (\LogicException $e) {
                $this->assertStringContainsString('cannot be serialized', $e->getMessage());
            }
        }
        $exported = var_export($client, true) . var_export($endpoint, true) . json_encode([$client, $endpoint]);
        $this->assertStringNotContainsString('hidden', $exported);
    }

    public function testReportsAnExplicitNullOnARequiredFieldAsUnusable(): void
    {
        foreach ([['proofHash' => null], ['consent' => ['consentPageId' => null] + Fixtures::capturedConsent()]] as $override) {
            $transport = new FakeTransport(FakeTransport::json(200, array_merge(self::SAVED, $override)));
            try {
                self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['i_1' => true]);
                $this->fail('No error');
            } catch (ConsentIQError $e) {
                $this->assertSame(ConsentIQError::INVALID_RESPONSE, $e->errorCode);
                $this->assertTrue($e->mayHaveSucceeded);
                $this->assertCount(1, $transport->requests);
            }
        }
    }

    public function testReportsAConsentPointMissingARequiredFieldAsUnusableWithoutRetrying(): void
    {
        $point = Fixtures::consentPoint(self::TOKEN);
        unset($point['content']['intro']);
        $transport = new FakeTransport(FakeTransport::json(200, $point), FakeTransport::json(200, $point));
        try {
            self::client($transport)->consentPoints->get(self::TOKEN);
            $this->fail('No error');
        } catch (ConsentIQError $e) {
            $this->assertSame(ConsentIQError::INVALID_RESPONSE, $e->errorCode);
            $this->assertTrue($e->mayHaveSucceeded);
            $this->assertCount(1, $transport->requests);
        }
    }

    public function testReadsAConsentPointWithAndWithoutALanguage(): void
    {
        $point = Fixtures::consentPoint(self::TOKEN);
        $transport = new FakeTransport(FakeTransport::json(200, $point), FakeTransport::json(200, $point));
        $client = self::client($transport);

        $read = $client->consentPoints->get(self::TOKEN);
        $client->consentPoints->get('a/b c', lang: 'hi');

        $this->assertSame('i_1', $read->consentItems[0]->consentItemId);
        $this->assertSame(['unknownFutureField' => 1], $read->additionalProperties);
        $this->assertSame('GET', $transport->requests[0]['method']);
        $this->assertSame(self::BASE . '/api/public/consent-point/' . self::TOKEN, $transport->requests[0]['url']);
        $this->assertSame(self::BASE . '/api/public/consent-point/a%2Fb%20c?lang=hi', $transport->requests[1]['url']);
        $this->assertNull($transport->requests[0]['body']);
    }

    public function testRefusesAnEmptyConsentPointTokenBeforeSending(): void
    {
        $transport = new FakeTransport();
        try {
            self::client($transport)->consentPoints->get('');
            $this->fail('No error');
        } catch (\InvalidArgumentException) {
            $this->assertSame([], $transport->requests);
        }
    }

    public function testRecordPostsModeApiWithTheKeyAndAGeneratedIdempotencyKey(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, self::SAVED + ['consent' => Fixtures::capturedConsent()]));
        $result = self::client($transport)->consents->record(token: self::TOKEN, email: 'person@example.com', items: ['i_1' => true]);

        $request = $transport->requests[0];
        $this->assertSame('POST', $request['method']);
        $this->assertSame(self::BASE . '/api/public/collect', $request['url']);
        $this->assertSame('Bearer iqk_test', $request['headers']['Authorization']);
        $this->assertSame('application/json', $request['headers']['Content-Type']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/D', $request['headers']['Idempotency-Key']);
        $this->assertEquals(['mode' => 'api', 'token' => self::TOKEN, 'email' => 'person@example.com', 'consentItemConsents' => ['i_1' => true]], $transport->body(0));
        $this->assertSame('c_1', $result->consentId);
        $this->assertSame('h_1', $result->proofHash);
        $this->assertFalse($result->replayed);
        $this->assertSame('pk', $result->consent?->propertyKey);
    }

    public function testRecordSendsEveryOptionalFieldARefusalAndTheCallersKeyAndReportsAReplay(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, self::SAVED, ['Idempotent-Replayed' => 'true']));
        $result = self::client($transport)->consents->record(
            token: self::TOKEN,
            phone: '9876543210',
            refusal: true,
            channel: ServerChannel::Ivr,
            evidenceRef: 'call-1',
            phoneCountry: 'IN',
            lang: 'hi',
            identityToken: 'v2.1.abc',
            idempotencyKey: 'order-1234',
        );

        $this->assertSame([
            'mode' => 'api',
            'token' => self::TOKEN,
            'channel' => 'ivr',
            'evidenceRef' => 'call-1',
            'identityToken' => 'v2.1.abc',
            'lang' => 'hi',
            'phone' => '9876543210',
            'phoneCountry' => 'IN',
            'refusal' => true,
        ], $transport->body(0));
        $this->assertSame('order-1234', $transport->requests[0]['headers']['Idempotency-Key']);
        $this->assertTrue($result->replayed);
        $this->assertNull($result->consent);
    }

    public function testKeepsItemMapsAsJsonObjects(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, self::SAVED));
        self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['0' => true, '1' => false]);
        $this->assertStringContainsString('"consentItemConsents":{"0":true,"1":false}', (string) $transport->requests[0]['body']);
    }

    public function testRetriesALostAnswerWithTheSameIdempotencyKey(): void
    {
        $transport = new FakeTransport(
            new TransportException('timed out', timedOut: true),
            FakeTransport::json(503, ['errorCode' => 'SERVICE_UNAVAILABLE']),
            FakeTransport::json(200, self::SAVED, ['idempotent-replayed' => 'true']),
        );
        $result = self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['i_1' => true]);

        $this->assertCount(3, $transport->requests);
        $keys = array_map(static fn (array $r): string => $r['headers']['Idempotency-Key'], $transport->requests);
        $this->assertCount(1, array_unique($keys));
        $this->assertTrue($result->replayed);
    }

    public function testPutsTheGeneratedKeyOnTheErrorAfterATimeoutSoTheCallerCanRepeatTheSave(): void
    {
        $timeout = new TransportException('timed out', timedOut: true);
        $transport = new FakeTransport($timeout, $timeout, $timeout, $timeout);
        try {
            self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['i_1' => true]);
            $this->fail('No error');
        } catch (ConsentIQError $e) {
            $this->assertSame(ConsentIQError::TIMEOUT, $e->errorCode);
            $this->assertSame(0, $e->status);
            $this->assertTrue($e->mayHaveSucceeded);
            $this->assertSame($transport->requests[0]['headers']['Idempotency-Key'], $e->idempotencyKey);
            $this->assertCount(4, $transport->requests);
            $this->assertSame($timeout, $e->getPrevious());
        }
    }

    public function testMapsTheProblemBodyOfARefusal(): void
    {
        $transport = new FakeTransport(FakeTransport::json(422, [
            'type' => 'about:blank',
            'title' => 'Unprocessable Content',
            'status' => 422,
            'detail' => 'Every required item must be granted',
            'error' => 'Every required item must be granted',
            'errorCode' => 'VALIDATION_ERROR',
            'field' => 'consentItemConsents',
            'success' => false,
        ]));
        try {
            self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['i_1' => false], idempotencyKey: 'order-1234');
            $this->fail('No error');
        } catch (ConsentIQError $e) {
            $this->assertSame('Every required item must be granted', $e->getMessage());
            $this->assertSame(422, $e->status);
            $this->assertSame('VALIDATION_ERROR', $e->errorCode);
            $this->assertSame(ErrorCode::ValidationError, $e->apiErrorCode());
            $this->assertSame('consentItemConsents', $e->field);
            $this->assertFalse($e->mayHaveSucceeded);
            $this->assertSame('order-1234', $e->idempotencyKey);
            $this->assertCount(1, $transport->requests);
        }
    }

    public function testDoesNotRetryAReusedKeyConflict(): void
    {
        $transport = new FakeTransport(FakeTransport::json(409, ['errorCode' => 'CONFLICT', 'code' => 'idempotency_key_reused', 'detail' => 'reused']));
        try {
            self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['i_1' => true]);
            $this->fail('No error');
        } catch (ConsentIQError $e) {
            $this->assertSame(409, $e->status);
            $this->assertSame(ConflictCode::IdempotencyKeyReused, $e->conflict());
            $this->assertFalse($e->mayHaveSucceeded);
            $this->assertCount(1, $transport->requests);
        }
    }

    public function testRetriesAnInProgressConflictAndSaysTheSaveMayHaveLanded(): void
    {
        $inProgress = FakeTransport::json(409, ['errorCode' => 'CONFLICT', 'code' => 'idempotency_in_progress']);
        $transport = new FakeTransport($inProgress, $inProgress, $inProgress, $inProgress);
        try {
            self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['i_1' => true]);
            $this->fail('No error');
        } catch (ConsentIQError $e) {
            $this->assertSame('idempotency_in_progress', $e->conflictCode);
            $this->assertTrue($e->mayHaveSucceeded);
            $this->assertCount(4, $transport->requests);
        }
    }

    public function testRecordNeedsAnApiKeyOneIdentifierOneDecisionAndAWellFormedKey(): void
    {
        $cases = [
            'apiKey is required' => static fn (ConsentIQ $c) => $c->consents->record(token: 't', email: 'a@b.co', items: []),
            'email or phone' => static fn (ConsentIQ $c) => $c->consents->record(token: 't', email: 'a@b.co', phone: '+911234567890', items: []),
            'refusal' => static fn (ConsentIQ $c) => $c->consents->record(token: 't', email: 'a@b.co', items: ['i' => true], refusal: true),
            'idempotencyKey' => static fn (ConsentIQ $c) => $c->consents->record(token: 't', email: 'a@b.co', items: [], idempotencyKey: "bad key\n"),
        ];
        foreach ($cases as $message => $call) {
            $transport = new FakeTransport();
            $client = self::client($transport, apiKey: $message === 'apiKey is required' ? null : 'iqk_test');
            try {
                $call($client);
                $this->fail("No error for {$message}");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($message, $e->getMessage());
                $this->assertSame([], $transport->requests);
            }
        }
    }

    public function testStatusSignsAnIdentityTokenWithTheIdentitySecret(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, ['success' => true, 'skip' => true, 'consentId' => 'c_1']));
        $result = self::client($transport, identitySecret: 'cid_secret')->consents->status(token: self::TOKEN, identifier: ' Person@Example.com ');

        $body = $transport->body(0);
        $this->assertSame(self::BASE . '/api/public/consent-status', $transport->requests[0]['url']);
        $this->assertSame(self::TOKEN, $body['token']);
        $this->assertSame(' Person@Example.com ', $body['identifier']);
        $this->assertArrayNotHasKey('redirect', $body);
        $this->assertIsString($body['identityToken']);
        [, $exp] = explode('.', $body['identityToken']);
        $this->assertSame(
            IdentityToken::sign('person@example.com', self::TOKEN, 'cid_secret', IdentityToken::DEFAULT_TTL_SECONDS, (int) $exp - IdentityToken::DEFAULT_TTL_SECONDS),
            $body['identityToken'],
        );
        $this->assertArrayNotHasKey('Authorization', $transport->requests[0]['headers']);
        $this->assertTrue($result->skip);
        $this->assertSame('c_1', $result->consentId);
        $this->assertNull($result->redirectUrl);
    }

    public function testStatusSendsAGivenTokenAndRedirectAsIs(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, ['success' => true, 'skip' => false]));
        $result = self::client($transport)->consents->status(token: self::TOKEN, identifier: '+919876543210', identityToken: 'v2.9.ff', redirect: 'https://shop.example.com/done');

        $this->assertSame('v2.9.ff', $transport->body(0)['identityToken']);
        $this->assertSame('https://shop.example.com/done', $transport->body(0)['redirect']);
        $this->assertFalse($result->skip);
    }

    public function testStatusNeedsASecretOrAToken(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        self::client(new FakeTransport())->consents->status(token: self::TOKEN, identifier: 'a@b.co');
    }

    public function testReportsAnAnswerMissingARequiredFieldAsUnusable(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, ['success' => true, 'consentId' => 'c']));
        try {
            self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['i_1' => true]);
            $this->fail('No error');
        } catch (ConsentIQError $e) {
            $this->assertSame(ConsentIQError::INVALID_RESPONSE, $e->errorCode);
            $this->assertTrue($e->mayHaveSucceeded);
        }
    }

    public function testReportsAnAnswerWithFieldsOfTheWrongTypeAsUnusable(): void
    {
        $transport = new FakeTransport(FakeTransport::json(200, ['consentId' => ['not' => 'a string'], 'proofHash' => 'h']));
        try {
            self::client($transport)->consents->record(token: self::TOKEN, email: 'a@b.co', items: ['i_1' => true]);
            $this->fail('No error');
        } catch (ConsentIQError $e) {
            $this->assertSame(ConsentIQError::INVALID_RESPONSE, $e->errorCode);
            $this->assertTrue($e->mayHaveSucceeded);
            $this->assertNotNull($e->idempotencyKey);
        }
    }

    public function testHandsOutAnInboundWebhookSharingItsTransport(): void
    {
        $transport = new FakeTransport(FakeTransport::json(202, ['success' => true, 'event_id' => 'ev_1', 'status' => 'accepted']));
        $endpoint = self::client($transport, apiKey: null)->inboundWebhook('https://consent.example.test/api/public/webhooks/in/e1', 'whsec_x');
        $result = $endpoint->assertConsent(new InboundIdentifier('email', 'a@b.co'), ['i_1' => true]);
        $this->assertSame('accepted', $result->status);
        $this->assertCount(1, $transport->requests);
    }

    public function testSendsTheSdkUserAgentAndTimeout(): void
    {
        $transport = new FakeTransport(new TransportResponse(200, [], '{"success":true,"skip":false}'));
        (new ConsentIQ(self::BASE, timeoutMs: 1234, transport: $transport))->consents->status(token: 't', identifier: 'a@b.co', identityToken: 'v2.1.a');
        $this->assertSame('consentiq-php/' . ConsentIQ::VERSION, $transport->requests[0]['headers']['User-Agent']);
        $this->assertSame('application/json', $transport->requests[0]['headers']['Accept']);
        $this->assertSame(1234, $transport->requests[0]['timeoutMs']);
    }
}
