<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

final readonly class InboundResult
{
    /**
     * @param string $eventId The event ID sent, yours or the generated one.
     * @param string $id ConsentIQ's own ID for the event.
     * @param string $status An InboundStatus value: accepted, applied or ignored.
     * @param bool $duplicate True when ConsentIQ had already received this event ID.
     */
    public function __construct(
        public string $eventId,
        public string $id,
        public string $status,
        public bool $duplicate,
    ) {
    }
}
