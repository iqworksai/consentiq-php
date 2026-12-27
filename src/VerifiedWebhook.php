<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\ConsentCreatedEvent;
use IQWorks\ConsentIQ\Generated\ConsentUpdatedEvent;
use IQWorks\ConsentIQ\Generated\ConsentWebhookEvent;
use IQWorks\ConsentIQ\Generated\ConsentWithdrawnEvent;
use IQWorks\ConsentIQ\Generated\DsrAssignedEvent;
use IQWorks\ConsentIQ\Generated\DsrCreatedEvent;
use IQWorks\ConsentIQ\Generated\DsrOverdueEvent;
use IQWorks\ConsentIQ\Generated\DsrStatusChangedEvent;
use IQWorks\ConsentIQ\Generated\DsrWebhookEvent;
use IQWorks\ConsentIQ\Generated\Protocol;
use IQWorks\ConsentIQ\Generated\WebhookEvent;
use IQWorks\ConsentIQ\Generated\WebhookTestEvent;

/**
 * A webhook whose signature verified. The typed accessors return null when the event is of another
 * kind, and throw an InvalidArgumentException when it is of that kind but lacks a required field.
 */
final readonly class VerifiedWebhook
{
    private const EVENT_CLASSES = [
        'consent.created' => ConsentCreatedEvent::class,
        'consent.updated' => ConsentUpdatedEvent::class,
        'consent.withdrawn' => ConsentWithdrawnEvent::class,
        'dsr.created' => DsrCreatedEvent::class,
        'dsr.status_changed' => DsrStatusChangedEvent::class,
        'dsr.assigned' => DsrAssignedEvent::class,
        'dsr.overdue' => DsrOverdueEvent::class,
    ];

    /** The event type, such as consent.created. */
    public string $type;
    /** The event id; the same on every retry, so a receiver can drop duplicates. */
    public ?string $id;

    /**
     * @internal Made by Webhook::verify().
     * @param array<string, mixed> $event
     */
    public function __construct(
        private array $event,
        private string $rawBody,
    ) {
        $this->type = is_string($event['type'] ?? null) ? $event['type'] : '';
        $this->id = is_string($event['id'] ?? null) ? $event['id'] : null;
    }

    public function isConsentEvent(): bool
    {
        return str_starts_with($this->type, 'consent.');
    }

    public function isDsrEvent(): bool
    {
        return str_starts_with($this->type, 'dsr.');
    }

    /** True for the test event sent from ConsentIQ's webhook settings. */
    public function isTestEvent(): bool
    {
        return $this->type === Protocol::WEBHOOK_TEST_EVENT_TYPE;
    }

    public function consentEvent(): ?ConsentWebhookEvent
    {
        return $this->isConsentEvent() ? ConsentWebhookEvent::fromJson($this->rawBody) : null;
    }

    public function dsrEvent(): ?DsrWebhookEvent
    {
        return $this->isDsrEvent() ? DsrWebhookEvent::fromJson($this->rawBody) : null;
    }

    public function testEvent(): ?WebhookTestEvent
    {
        return $this->isTestEvent() ? WebhookTestEvent::fromJson($this->rawBody) : null;
    }

    /** The event as the model for its exact type, or null for a type this SDK does not know yet. */
    public function typedEvent(): ConsentCreatedEvent|ConsentUpdatedEvent|ConsentWithdrawnEvent|DsrCreatedEvent|DsrStatusChangedEvent|DsrAssignedEvent|DsrOverdueEvent|WebhookTestEvent|null
    {
        if ($this->isTestEvent()) {
            return $this->testEvent();
        }
        $class = self::EVENT_CLASSES[$this->type] ?? null;
        return $class === null ? null : $class::fromJson($this->rawBody);
    }

    /** The common envelope, which every event type has, with its data left untyped. */
    public function envelope(): WebhookEvent
    {
        return WebhookEvent::fromJson($this->rawBody);
    }

    /** @return array<string, mixed> The decoded event. */
    public function toArray(): array
    {
        return $this->event;
    }
}
