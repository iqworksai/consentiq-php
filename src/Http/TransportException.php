<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Http;

/** No complete answer arrived: the connection failed, dropped or timed out, or the body was over the size cap. */
final class TransportException extends \RuntimeException
{
    /**
     * @param bool $tooLarge True when an answer arrived but its body was over TransportResponse::MAX_BODY_BYTES.
     * @param int $status The answer's status when it is known, otherwise 0.
     */
    public function __construct(
        string $message,
        public readonly bool $timedOut = false,
        ?\Throwable $previous = null,
        public readonly bool $tooLarge = false,
        public readonly int $status = 0,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
