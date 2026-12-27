# consentiq-php

Server-side PHP SDK for ConsentIQ. Record consent from your backend, check whether a person already
consented, send events from your own systems through an inbound webhook, and verify the webhooks
ConsentIQ sends you.

PHP 8.2 or later, with ext-curl, ext-json and ext-mbstring. No other runtime dependencies.

```bash
composer require iqworks/consentiq
```

## Set up

```php
use IQWorks\ConsentIQ\ConsentIQ;

$consentiq = new ConsentIQ(
    baseUrl: 'https://<your ConsentIQ host>',                   // as the integration guide shows it
    apiKey: getenv('CONSENTIQ_KEY') ?: null,                     // server API key from the property's Credentials
    identitySecret: getenv('CONSENTIQ_IDENTITY_SECRET') ?: null, // optional, for consents->status()
);
```

Keep the API key and secrets on your server. Never send them to a browser or an app.

## Record consent

```php
use IQWorks\ConsentIQ\Generated\ServerChannel;

$point = $consentiq->consentPoints->get('<consent point token>');
// $point->consentItems: list of ConsentPointItem with consentItemId, label, description, dataItems, isRequired

$result = $consentiq->consents->record(
    token: '<consent point token>',
    email: 'person@example.com',          // or phone: '+919876543210'
    items: ['<consent_item_id>' => true], // every required item must be true
    channel: ServerChannel::Api,          // optional: Api, Chatbot or Ivr
    evidenceRef: 'order-1234',            // optional: what proves the person agreed
    idempotencyKey: 'order-1234',         // recommended: your own ID for this one decision
);
// $result->consentId, $result->proofHash
```

The plain strings `api`, `chatbot` and
`ivr` work too. To record that every item was declined, pass `refusal: true` in place of `items`.

Each save carries an idempotency key, and a failed or timed-out request is retried with the same
key, so a retry returns the first record instead of creating a second one. Pass your own
`idempotencyKey`, built from the order, call or message ID, so a repeat that starts on your side is
covered too, such as a redelivered message or a restarted worker. A key is remembered for a day.

- It takes 8 to 128 letters, digits, `-` or `_`. Hash an ID that has other characters, such as a
  WhatsApp message ID: `hash('sha256', $messageId)`. `Consents::isValidIdempotencyKey()` checks one.
- Use a new key for each new decision. The same key with different input is refused with the code
  `idempotency_key_reused`.

If `record()` still fails after its retries, the error carries the key it used. Call it again with
that key and the same input:

```php
use IQWorks\ConsentIQ\ConsentIQError;

try {
    $consentiq->consents->record(...$input);
} catch (ConsentIQError $error) {
    if (!$error->mayHaveSucceeded) {
        throw $error;
    }
    saveForLater([...$input, 'idempotencyKey' => $error->idempotencyKey]);
}
```

`$result->replayed` is true when ConsentIQ answered from an earlier save with the same key.

## Check existing consent

```php
$status = $consentiq->consents->status(
    token: '<consent point token>',
    identifier: 'person@example.com',
);
// $status->skip, $status->consentId
```

The client signs an identity token with `identitySecret`. To sign one yourself, for example to hand
it to a web page, use `IdentityToken::sign($identifier, $consentPointToken, $secret)`. Phone numbers
must be in E.164 form with their country code. An identifier ConsentIQ would refuse, such as an email
without a dot in its domain or a phone number too short to be valid, throws an
`InvalidArgumentException` instead of signing a token the server cannot match.
`IdentityToken::normalizeIdentifier()` returns the form the token is signed over.

Pass `redirect` with a URL on one of the consent page's redirect origins to get it back signed as
`redirectUrl` when `skip` is true.

## Send events from your systems

Create an endpoint under **Settings > Inbound webhooks** in ConsentIQ and keep its URL and signing
secret.

```php
use IQWorks\ConsentIQ\Generated\InboundDsrStatus;
use IQWorks\ConsentIQ\Generated\InboundIdentifier;

$endpoint = $consentiq->inboundWebhook(
    url: (string) getenv('CONSENTIQ_INBOUND_URL'),
    secret: (string) getenv('CONSENTIQ_INBOUND_SECRET'),
);

$endpoint->assertConsent(
    new InboundIdentifier('email', 'person@example.com'),
    ['<consent_item_id>' => true],
    eventId: 'crm-event-123', // optional; a resend with the same id is ignored
);
$endpoint->withdrawConsent(new InboundIdentifier('email', 'person@example.com'), ['<consent_item_id>' => false]);
$endpoint->updateDsrStatus('DSR-0042', InboundDsrStatus::Completed);
```

`InboundWebhook` can also be created on its own with `new InboundWebhook($url, $secret)`, without an
API key.

## Verify ConsentIQ's webhooks

```php
use IQWorks\ConsentIQ\Webhook;
use IQWorks\ConsentIQ\WebhookVerificationError;

$rawBody = (string) file_get_contents('php://input');
try {
    $webhook = Webhook::verify($rawBody, $_SERVER, (string) getenv('CONSENTIQ_WEBHOOK_SECRET'));
} catch (WebhookVerificationError $e) {
    http_response_code(400); // $e->reason says why, such as WebhookVerificationFailure::SignatureMismatch
    exit;
}
if ($webhook->isConsentEvent()) {
    $consent = $webhook->consentEvent(); // $consent->data->decisions->purposes ...
} elseif ($webhook->isTestEvent()) {
    // sent from ConsentIQ's webhook settings
}
http_response_code(200);
```

Pass the raw body: the signature covers the exact bytes. The headers can be `$_SERVER`, an array of
request headers in any case (such as a PSR-7 request's `getHeaders()`), or the `X-IQWorks-Signature`
value itself. `Webhook::verify` throws a `WebhookVerificationError` with a `reason` when the
signature is missing, malformed, too old or wrong, or the body is not a ConsentIQ event, and an
`InvalidArgumentException` when the secret is empty. Any `v1` in the header that matches verifies, so
a webhook signed with an old and a new secret during a rotation passes.

It returns a `VerifiedWebhook`: `type` and `id`, `isConsentEvent()`, `isDsrEvent()` and
`isTestEvent()`, typed accessors (`consentEvent()`, `dsrEvent()`, `testEvent()`, `typedEvent()` for
the model of the exact event type, and `envelope()`), and `toArray()` for the decoded event. An
accessor for another kind of event returns null. The models keep any field they do not name in
`additionalProperties`. `Webhook::sign()` makes the same signature, for tests.

## Errors and retries

A refused request throws `ConsentIQError` with `status`, `errorCode`, `field` and `conflictCode`
(`apiErrorCode()` and `conflict()` return them as enum cases). Network failures, timeouts, `429` and
`5xx` answers are retried up to three times with backoff, honoring `Retry-After`.
`mayHaveSucceeded` is true when the request may have been recorded even though no answer arrived,
and `idempotencyKey` is the key `consents->record()` sent. Tune it with `retries`, `baseDelayMs`,
`maxDelayMs` and `timeoutMs`; `retries: 0` sends each request once. `Retry-After` is read as whole seconds
or an HTTP date, and never waits longer than `maxDelayMs`. Redirects are not followed: a `3xx` is
refused, so the API key never goes to another host. A success answer that is not JSON, lacks a field
the model requires or is over 10 MiB throws `INVALID_RESPONSE` with `mayHaveSucceeded` true, and is
not retried.

The client, `consents`, `consentPoints` and `InboundWebhook` refuse `serialize()`: build them again from
your configuration. Keys and secrets stay out of `var_dump()`, `print_r()`, `var_export()` and stack
traces.

Requests go through ext-curl. To use your own PSR-18 client instead, install `psr/http-client` and
`psr/http-factory` and pass a `Psr18Transport`. Set the timeout on that client, since PSR-18 has no
per-request timeout, and turn off its redirect following. Some clients follow redirects by default,
Symfony's HttpClient among them (set `max_redirects` to 0), and one that follows a redirect can send
the API key to another host:

```php
use IQWorks\ConsentIQ\Http\Psr18Transport;

$consentiq = new ConsentIQ(
    baseUrl: 'https://<your ConsentIQ host>',
    apiKey: getenv('CONSENTIQ_KEY') ?: null,
    transport: new Psr18Transport($psr18Client, $requestFactory, $streamFactory),
);
```

## Development

```bash
composer install
git clone https://github.com/iqworksai/consentiq-sdk-tests.git consentiq-sdk-tests
composer test      # unit tests and the shared conformance vectors
composer lint      # PSR-12 via PHP-CS-Fixer
composer analyse   # PHPStan level 8
```

The conformance test reads `consentiq-sdk-tests/vectors/vectors.json`, or the path in
`CONSENTIQ_SDK_VECTORS`, and fails when the file is missing.

`src/Generated/` holds the models, enums, protocol constants and operation descriptors, generated
from the ConsentIQ OpenAPI spec, API version 1.0.0 and webhook contract version 2026-09-10. Do not
edit those files by hand: they are replaced whenever the spec changes, and `.generated-manifest`
lists them.

## License

[MIT](LICENSE)
