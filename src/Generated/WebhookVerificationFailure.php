<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** Why a receiver refuses a webhook. The SDK test vectors use these as their expected outcomes. */
enum WebhookVerificationFailure: string
{
    case InvalidPayload = 'invalid_payload';
    case MalformedSignature = 'malformed_signature';
    case MissingSignature = 'missing_signature';
    case SignatureMismatch = 'signature_mismatch';
    case TimestampOutOfTolerance = 'timestamp_out_of_tolerance';
}
