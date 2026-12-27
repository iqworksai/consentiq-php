<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\CapturedConsent;

final readonly class RecordConsentResult
{
    /**
     * @param bool $replayed True when ConsentIQ answered from an earlier save with the same idempotency key.
     * @param CapturedConsent|null $consent What was recorded. Left out of an answer replayed for an idempotency key.
     */
    public function __construct(
        public string $consentId,
        public string $proofHash,
        public bool $replayed,
        public ?CapturedConsent $consent = null,
    ) {
    }
}
