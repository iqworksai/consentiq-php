<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** The data of a dsr.* webhook. subject and details carry personal data only for an endpoint whose Admin turned it on. */
final readonly class DsrWebhookData
{
    /** The keys this object always has, by their wire names. A required key may still hold null where the field is nullable. */
    public const REQUIRED_FIELDS = ['assignee_id', 'country', 'dsr_id', 'regulation', 'request_id', 'request_type', 'status', 'subject', 'subject_email_hash', 'submitted_at'];

    /** The required keys that are never null, by their wire names: the required fields the spec does not make nullable. */
    public const NON_NULL_FIELDS = ['dsr_id', 'request_type'];

    /**
     * @param string|null $requestId The reference the person was given.
     * @param int|null $daysOpen On dsr.overdue.
     * @param string|null $details The request details as submitted, with personal data on.
     * @param int|null $dueDays On dsr.overdue.
     * @param string|null $previousAssigneeId On dsr.assigned.
     * @param string|null $previousStatus On dsr.status_changed.
     * @param string|null $subjectRelationship Not sent on dsr.overdue.
     * @param string|null $subjectType Not sent on dsr.overdue.
     * @param string|null $updatedAt Not sent on dsr.overdue.
     * @param array<string, mixed> $additionalProperties Fields the spec does not name, kept as received.
     */
    public function __construct(
        public ?string $assigneeId,
        public ?string $country,
        public string $dsrId,
        public ?DsrWebhookRegulation $regulation,
        public ?string $requestId,
        public string $requestType,
        public ?string $status,
        public ?DsrWebhookSubject $subject,
        public ?string $subjectEmailHash,
        public ?string $submittedAt,
        public ?int $daysOpen = null,
        public ?string $details = null,
        public ?int $dueDays = null,
        public ?string $previousAssigneeId = null,
        public ?string $previousStatus = null,
        public ?string $subjectRelationship = null,
        public ?string $subjectType = null,
        public ?string $updatedAt = null,
        public array $additionalProperties = [],
    ) {
    }

    /**
     * Decodes a JSON object. Unlike json_decode(..., true), an empty {} in an untyped field stays an object, so it is sent back as {}.
     *
     * @throws \JsonException when the text is not JSON
     * @throws \InvalidArgumentException when it is not an object or a required field is missing
     */
    public static function fromJson(string $json): self
    {
        $data = json_decode($json, false, 512, JSON_THROW_ON_ERROR);
        if (!$data instanceof \stdClass) {
            throw new \InvalidArgumentException('DsrWebhookData expects a JSON object');
        }
        return self::fromArray(get_object_vars($data));
    }

    /**
     * @param array<string, mixed> $data A decoded JSON object.
     * @throws \InvalidArgumentException when a required field is missing
     */
    public static function fromArray(array $data): self
    {
        foreach (self::REQUIRED_FIELDS as $key) {
            if (!array_key_exists($key, $data)) {
                throw new \InvalidArgumentException('DsrWebhookData needs the field ' . $key);
            }
        }
        return new self(
            assigneeId: $data['assignee_id'] ?? null,
            country: $data['country'] ?? null,
            dsrId: $data['dsr_id'],
            regulation: isset($data['regulation']) ? DsrWebhookRegulation::fromArray((array) $data['regulation']) : null,
            requestId: $data['request_id'] ?? null,
            requestType: $data['request_type'],
            status: $data['status'] ?? null,
            subject: isset($data['subject']) ? DsrWebhookSubject::fromArray((array) $data['subject']) : null,
            subjectEmailHash: $data['subject_email_hash'] ?? null,
            submittedAt: $data['submitted_at'] ?? null,
            daysOpen: $data['days_open'] ?? null,
            details: $data['details'] ?? null,
            dueDays: $data['due_days'] ?? null,
            previousAssigneeId: $data['previous_assignee_id'] ?? null,
            previousStatus: $data['previous_status'] ?? null,
            subjectRelationship: $data['subject_relationship'] ?? null,
            subjectType: $data['subject_type'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
            additionalProperties: array_diff_key($data, array_flip(['assignee_id', 'country', 'dsr_id', 'regulation', 'request_id', 'request_type', 'status', 'subject', 'subject_email_hash', 'submitted_at', 'days_open', 'details', 'due_days', 'previous_assignee_id', 'previous_status', 'subject_relationship', 'subject_type', 'updated_at'])),
        );
    }

    /** @return array<string, mixed> The JSON object to send; an optional field that is null is left out. */
    public function toArray(): array
    {
        $out = [
            'assignee_id' => $this->assigneeId,
            'country' => $this->country,
            'dsr_id' => $this->dsrId,
            'regulation' => $this->regulation === null ? null : $this->regulation->toArray(),
            'request_id' => $this->requestId,
            'request_type' => $this->requestType,
            'status' => $this->status,
            'subject' => $this->subject === null ? null : $this->subject->toArray(),
            'subject_email_hash' => $this->subjectEmailHash,
            'submitted_at' => $this->submittedAt,
        ];
        if ($this->daysOpen !== null) {
            $out['days_open'] = $this->daysOpen;
        }
        if ($this->details !== null) {
            $out['details'] = $this->details;
        }
        if ($this->dueDays !== null) {
            $out['due_days'] = $this->dueDays;
        }
        if ($this->previousAssigneeId !== null) {
            $out['previous_assignee_id'] = $this->previousAssigneeId;
        }
        if ($this->previousStatus !== null) {
            $out['previous_status'] = $this->previousStatus;
        }
        if ($this->subjectRelationship !== null) {
            $out['subject_relationship'] = $this->subjectRelationship;
        }
        if ($this->subjectType !== null) {
            $out['subject_type'] = $this->subjectType;
        }
        if ($this->updatedAt !== null) {
            $out['updated_at'] = $this->updatedAt;
        }
        return $out + $this->additionalProperties;
    }
}
