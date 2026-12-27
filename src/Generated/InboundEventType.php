<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

enum InboundEventType: string
{
    case ConsentAsserted = 'consent.asserted';
    case ConsentWithdrawn = 'consent.withdrawn';
    case DsrStatusUpdate = 'dsr.status_update';
}
