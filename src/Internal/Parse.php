<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Internal;

use IQWorks\ConsentIQ\ConsentIQError;

/** @internal */
final class Parse
{
    /**
     * Builds a model from an answer, reporting a missing field or one of the wrong type as an unusable
     * answer rather than letting a TypeError escape.
     *
     * @template T
     * @param \Closure(): T $build
     * @return T
     */
    public static function model(\Closure $build, int $status, bool $mayHaveSucceeded, ?string $idempotencyKey): mixed
    {
        try {
            return $build();
        } catch (\TypeError | \InvalidArgumentException $e) {
            throw self::invalid($status, $mayHaveSucceeded, $idempotencyKey, $e);
        }
    }

    public static function invalid(int $status, bool $mayHaveSucceeded, ?string $idempotencyKey, ?\Throwable $previous = null): ConsentIQError
    {
        return new ConsentIQError(
            'ConsentIQ answered with a body this SDK could not read',
            status: $status,
            errorCode: ConsentIQError::INVALID_RESPONSE,
            mayHaveSucceeded: $mayHaveSucceeded,
            idempotencyKey: $idempotencyKey,
            previous: $previous,
        );
    }
}
