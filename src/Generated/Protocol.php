<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** The protocol rules the spec publishes under x-consentiq-protocol. */
final class Protocol
{
    public const API_VERSION = '1.0.0';
    public const COLLECT_SERVER_MODE = 'api';
    public const ERROR_REASONS = ['captcha_required'];
    public const IDEMPOTENCY_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789-_';
    public const IDEMPOTENCY_CONFLICT_CODES = ['idempotency_in_progress', 'idempotency_key_reused'];
    public const IDEMPOTENCY_HEADER = 'Idempotency-Key';
    public const IDEMPOTENCY_MAX_LENGTH = 128;
    public const IDEMPOTENCY_MIN_LENGTH = 8;
    public const IDEMPOTENCY_KEY_PATTERN_ECMA = '^[A-Za-z0-9_-]{8,128}$';
    public const IDEMPOTENCY_KEY_REGEX = '/\\A[\\-0-9A-Z_a-z]{8,128}\\z/';
    public const IDEMPOTENCY_REPLAYED_HEADER = 'Idempotent-Replayed';
    public const IDEMPOTENCY_WINDOW_SECONDS = 86400;
    public const IDENTITY_TOKEN_ALGORITHM = 'HMAC-SHA512';
    public const IDENTITY_TOKEN_DEFAULT_TTL_SECONDS = 600;
    public const IDENTITY_TOKEN_FORMAT = 'v2.<expiry unix seconds>.<hex HMAC-SHA512 of "<identifier>:<consent point token>:<expiry>">';
    public const IDENTITY_TOKEN_TTL_SECONDS_MAX = 3600;
    public const IDENTITY_TOKEN_TTL_SECONDS_MIN = 1;
    public const IDENTITY_TOKEN_VERSION = 'v2';
    public const INBOUND_MAX_BODY_BYTES = 131072;
    public const SIGNATURE_ALGORITHM = 'HMAC-SHA256';
    public const SIGNATURE_HEADER = 'X-IQWorks-Signature';
    public const SIGNATURE_SCHEME = 't=<unix seconds>,v1=<hex HMAC-SHA256 of "<t>.<raw body>">';
    public const SIGNATURE_TOLERANCE_SECONDS = 300;
    public const WEBHOOK_CONTRACT_VERSION = '2026-09-10';
    public const WEBHOOK_EVENT_TYPES = ['consent.created', 'consent.updated', 'consent.withdrawn', 'dsr.created', 'dsr.status_changed', 'dsr.assigned', 'dsr.overdue'];
    public const WEBHOOK_TEST_EVENT_TYPE = 'webhook.test';
    public const WEBHOOK_VERIFICATION_FAILURES = ['missing_signature', 'malformed_signature', 'timestamp_out_of_tolerance', 'signature_mismatch', 'invalid_payload'];
}
