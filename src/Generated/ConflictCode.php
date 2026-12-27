<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** Sent as code on a 409 from collect with an Idempotency-Key. idempotency_in_progress: try again shortly. idempotency_key_reused: the key was used for a different request. */
enum ConflictCode: string
{
    case IdempotencyInProgress = 'idempotency_in_progress';
    case IdempotencyKeyReused = 'idempotency_key_reused';
}
