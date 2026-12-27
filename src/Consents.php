<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\CollectRequest;
use IQWorks\ConsentIQ\Generated\CollectResponse;
use IQWorks\ConsentIQ\Generated\ConsentStatusRequest;
use IQWorks\ConsentIQ\Generated\ConsentStatusResponse;
use IQWorks\ConsentIQ\Generated\Operations;
use IQWorks\ConsentIQ\Generated\Protocol;
use IQWorks\ConsentIQ\Generated\ServerChannel;
use IQWorks\ConsentIQ\Http\HttpClient;
use IQWorks\ConsentIQ\Internal\Parse;
use IQWorks\ConsentIQ\Internal\RefusesSerialization;
use IQWorks\ConsentIQ\Internal\Secret;
use IQWorks\ConsentIQ\Internal\Support;

/** Records consent and checks whether a person already consented. */
final class Consents
{
    use RefusesSerialization;

    private readonly ?Secret $apiKey;
    private readonly ?Secret $identitySecret;

    /**
     * @internal Reach it as $consentiq->consents.
     * @param \Closure(\IQWorks\ConsentIQ\Generated\Operation, array<string, string>=, array<string, string|null>=): string $url
     */
    public function __construct(
        private readonly HttpClient $http,
        private readonly \Closure $url,
        #[\SensitiveParameter] ?string $apiKey,
        #[\SensitiveParameter] ?string $identitySecret,
    ) {
        $this->apiKey = $apiKey === null ? null : new Secret($apiKey);
        $this->identitySecret = $identitySecret === null ? null : new Secret($identitySecret);
    }

    /** @return array<string, mixed> What var_dump() and print_r() show: whether a key and secret are set, never their values. */
    public function __debugInfo(): array
    {
        return ['apiKey' => $this->apiKey === null ? null : '[redacted]', 'identitySecret' => $this->identitySecret === null ? null : '[redacted]'];
    }

    /** True when the key is one ConsentIQ accepts as an Idempotency-Key: 8 to 128 letters, digits, `-` or `_`. */
    public static function isValidIdempotencyKey(string $key): bool
    {
        return preg_match(Protocol::IDEMPOTENCY_KEY_REGEX, $key) === 1;
    }

    /**
     * Records one consent decision. Pass email or phone, and items or refusal: true.
     *
     * The save carries an idempotency key and is retried with that same key after a timeout, a lost
     * connection, a 429 or a 5xx, so a retry returns the first record instead of making a second.
     *
     * @param string $token The consent point token.
     * @param string|null $email The person's email, when the consent page identifies people by email.
     * @param string|null $phone The person's phone number, when the consent page identifies people by phone.
     * @param array<array-key, bool>|null $items Consent item ID to true (granted) or false (declined). Every required item must be true.
     * @param bool $refusal Records an all-declined decision in place of items.
     * @param ServerChannel|string|null $channel Where the person agreed, shown on the record: api, chatbot or ivr.
     * @param string|null $evidenceRef A call ID, recording reference or conversation ID that proves the person agreed.
     * @param string|null $phoneCountry Two-letter country code for a phone number sent without its country code.
     * @param string|null $lang Language code the notice was shown in.
     * @param string|null $identityToken A v2 identity token, which records the consent as verified by your organization.
     * @param string|null $idempotencyKey Makes the save safe to repeat: the same key with the same request returns the
     *     first record for a day. One is generated per call when omitted; pass your own, built from the order, call or
     *     message ID, to keep that safety across restarts.
     * @throws ConsentIQError When ConsentIQ refuses the save, or no answer arrives after the retries.
     * @throws \InvalidArgumentException When the input cannot be sent as it is.
     */
    public function record(
        string $token,
        ?string $email = null,
        ?string $phone = null,
        ?array $items = null,
        bool $refusal = false,
        ServerChannel|string|null $channel = null,
        ?string $evidenceRef = null,
        ?string $phoneCountry = null,
        ?string $lang = null,
        #[\SensitiveParameter] ?string $identityToken = null,
        ?string $idempotencyKey = null,
    ): RecordConsentResult {
        if ($this->apiKey === null) {
            throw new \InvalidArgumentException(
                "apiKey is required to record consent: create a server API key under the property's Credentials"
            );
        }
        if (($email === null) === ($phone === null)) {
            throw new \InvalidArgumentException('Pass the person\'s email or phone, one of the two');
        }
        if ($refusal === ($items !== null)) {
            throw new \InvalidArgumentException('Pass items, or refusal: true to record that every item was declined');
        }
        $idempotencyKey ??= Support::uuid();
        if (!self::isValidIdempotencyKey($idempotencyKey)) {
            throw new \InvalidArgumentException('idempotencyKey must be 8 to 128 letters, digits, hyphens or underscores');
        }

        $request = new CollectRequest(
            mode: Protocol::COLLECT_SERVER_MODE,
            token: $token,
            channel: $channel instanceof ServerChannel ? $channel->value : $channel,
            consentItemConsents: $items,
            email: $email,
            evidenceRef: $evidenceRef,
            identityToken: $identityToken,
            lang: $lang,
            phone: $phone,
            phoneCountry: $phoneCountry,
            refusal: $refusal ? true : null,
        );

        $apiKey = $this->apiKey->reveal();
        $operation = Operations::recordConsent();
        $response = $this->http->send(
            $operation->method,
            ($this->url)($operation),
            Support::encodeJson($request->toArray()),
            static fn (): array => ['Authorization' => "Bearer {$apiKey}"],
            $idempotencyKey,
        );
        $answer = Parse::model(static fn () => CollectResponse::fromArray($response['body']), $response['status'], true, $idempotencyKey);
        return new RecordConsentResult(
            consentId: $answer->consentId,
            proofHash: $answer->proofHash,
            replayed: strtolower($response['headers'][strtolower(Protocol::IDEMPOTENCY_REPLAYED_HEADER)] ?? '') === 'true',
            consent: $answer->consent,
        );
    }

    /**
     * Checks whether a person already holds a current consent on a consent page. The client signs an
     * identity token with its identitySecret unless you pass one.
     *
     * @param string $token The consent point token.
     * @param string $identifier The person's email or phone number (E.164).
     * @param string|null $identityToken Sent as is. Without it, the client signs one with its identitySecret.
     * @param string|null $redirect A URL to have signed and returned as redirectUrl when the person may skip. Its origin
     *     must be one of the consent page's redirects.
     * @throws ConsentIQError
     * @throws \InvalidArgumentException When there is no identity secret or token, or the identifier would be refused.
     */
    public function status(
        string $token,
        string $identifier,
        #[\SensitiveParameter] ?string $identityToken = null,
        ?string $redirect = null,
    ): ConsentStatusResult {
        if ($identityToken === null) {
            if ($this->identitySecret === null) {
                throw new \InvalidArgumentException(
                    'identitySecret is required to check consent from a server, or pass identityToken'
                );
            }
            $identityToken = IdentityToken::sign($identifier, $token, $this->identitySecret->reveal());
        }
        $request = new ConsentStatusRequest(
            token: $token,
            identifier: $identifier,
            identityToken: $identityToken,
            redirect: $redirect,
        );
        $operation = Operations::getConsentStatus();
        $response = $this->http->send($operation->method, ($this->url)($operation), Support::encodeJson($request->toArray()));
        $answer = Parse::model(static fn () => ConsentStatusResponse::fromArray($response['body']), $response['status'], true, null);
        return new ConsentStatusResult(
            skip: $answer->skip,
            consentId: $answer->consentId,
            redirectUrl: $answer->redirectUrl,
        );
    }
}
