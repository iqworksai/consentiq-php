<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

final readonly class ConsentStatusResult
{
    /**
     * @param bool $skip True when the person already holds a current consent with every required item granted.
     * @param string|null $consentId Only when skip is true and the identity token verified.
     * @param string|null $redirectUrl Only when skip is true, the identity token verified and a redirect was asked for.
     */
    public function __construct(
        public bool $skip,
        public ?string $consentId = null,
        public ?string $redirectUrl = null,
    ) {
    }
}
