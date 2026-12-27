<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** The state of one purpose, category or channel decision: granted, denied, or withdrawn after it was granted. */
enum WebhookDecisionStatus: string
{
    case Denied = 'denied';
    case Granted = 'granted';
    case Withdrawn = 'withdrawn';
}
