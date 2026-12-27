<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\WebhookVerificationFailure;

/** A webhook that did not verify. Answer it with a 400 and do not act on it. */
final class WebhookVerificationError extends \RuntimeException
{
    public function __construct(
        public readonly WebhookVerificationFailure $reason,
        string $message,
    ) {
        parent::__construct($message);
    }
}
