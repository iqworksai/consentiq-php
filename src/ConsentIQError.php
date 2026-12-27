<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\ConflictCode;
use IQWorks\ConsentIQ\Generated\ErrorCode;

/**
 * A request ConsentIQ refused, or one that got no usable answer after its retries.
 */
final class ConsentIQError extends \RuntimeException
{
    /** No answer arrived within the timeout. */
    public const TIMEOUT = 'TIMEOUT';
    /** The connection failed or dropped. */
    public const NETWORK_ERROR = 'NETWORK_ERROR';
    /** A success status whose body was not a ConsentIQ answer. */
    public const INVALID_RESPONSE = 'INVALID_RESPONSE';
    /** A failure status without a ConsentIQ problem body, such as a proxy's error page. */
    public const HTTP_ERROR = 'HTTP_ERROR';

    /**
     * @param int $status The HTTP status, or 0 when no answer arrived.
     * @param string $errorCode An ErrorCode value from the API, or one of this class's constants.
     * @param bool $mayHaveSucceeded True when this request, or an earlier attempt at it, may have been recorded before it failed.
     * @param string|null $idempotencyKey The key consents->record() sent. Call it again with this key and the same input to avoid a second record.
     * @param string|null $conflictCode A ConflictCode value on a 409, such as idempotency_key_reused.
     * @param string|null $field The request field at fault, when there is one.
     * @param array<string, mixed>|null $body The problem body as ConsentIQ sent it.
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $errorCode,
        public readonly bool $mayHaveSucceeded,
        public readonly ?string $idempotencyKey = null,
        public readonly ?string $conflictCode = null,
        public readonly ?string $field = null,
        public readonly ?array $body = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    /**
     * @internal
     * @param array<string, mixed>|null $body
     */
    public static function fromResponse(int $status, ?array $body, bool $mayHaveSucceeded, ?string $idempotencyKey): self
    {
        $text = static fn (string $key): ?string => isset($body[$key]) && is_string($body[$key]) && $body[$key] !== '' ? $body[$key] : null;
        return new self(
            $text('detail') ?? $text('error') ?? "ConsentIQ answered {$status}",
            status: $status,
            errorCode: $text('errorCode') ?? self::HTTP_ERROR,
            mayHaveSucceeded: $mayHaveSucceeded,
            idempotencyKey: $idempotencyKey,
            conflictCode: $text('code'),
            field: $text('field'),
            body: $body,
        );
    }

    /** The errorCode as an ErrorCode case, or null for a code this SDK set itself or does not know. */
    public function apiErrorCode(): ?ErrorCode
    {
        return ErrorCode::tryFrom($this->errorCode);
    }

    /** The conflictCode as a ConflictCode case, or null. */
    public function conflict(): ?ConflictCode
    {
        return $this->conflictCode === null ? null : ConflictCode::tryFrom($this->conflictCode);
    }
}
