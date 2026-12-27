<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** Every operation of the ConsentIQ server API. */
final class Operations
{
    /** Read a consent page */
    public static function getConsentPoint(): Operation
    {
        return new Operation(
            operationId: 'getConsentPoint',
            method: 'GET',
            path: '/api/public/consent-point/{token}',
            pathParams: ['token'],
            queryParams: ['lang', 'ui'],
            idempotent: false,
            auth: null,
            requestBody: null,
            response: 'ConsentPoint',
            successStatuses: [200],
            errorCodes: ['NOT_FOUND', 'RATE_LIMITED', 'SERVICE_UNAVAILABLE'],
        );
    }

    /** Check whether a person already consented */
    public static function getConsentStatus(): Operation
    {
        return new Operation(
            operationId: 'getConsentStatus',
            method: 'POST',
            path: '/api/public/consent-status',
            pathParams: [],
            queryParams: [],
            idempotent: false,
            auth: null,
            requestBody: 'ConsentStatusRequest',
            response: 'ConsentStatusResponse',
            successStatuses: [200],
            errorCodes: ['CAPTCHA_REQUIRED', 'INTERNAL_ERROR', 'MISSING_REQUIRED_FIELD', 'NOT_FOUND', 'ORIGIN_NOT_ALLOWED', 'RATE_LIMITED', 'SERVICE_UNAVAILABLE'],
        );
    }

    /** Record a consent decision */
    public static function recordConsent(): Operation
    {
        return new Operation(
            operationId: 'recordConsent',
            method: 'POST',
            path: '/api/public/collect',
            pathParams: [],
            queryParams: [],
            idempotent: true,
            auth: 'bearer',
            requestBody: 'CollectRequest',
            response: 'CollectResponse',
            successStatuses: [200],
            errorCodes: ['CAPTCHA_FAILED', 'CAPTCHA_REQUIRED', 'CONFLICT', 'FORBIDDEN', 'IDENTITY_NOT_VERIFIED', 'INTERNAL_ERROR', 'INVALID_INPUT', 'MISSING_REQUIRED_FIELD', 'NOT_FOUND', 'ORIGIN_NOT_ALLOWED', 'RATE_LIMITED', 'SERVICE_UNAVAILABLE', 'UNAUTHORIZED', 'VALIDATION_ERROR'],
        );
    }

    /** Send an event from your own systems */
    public static function sendInboundEvent(): Operation
    {
        return new Operation(
            operationId: 'sendInboundEvent',
            method: 'POST',
            path: '/api/public/webhooks/in/{endpointId}',
            pathParams: ['endpointId'],
            queryParams: [],
            idempotent: false,
            auth: 'signature',
            requestBody: 'InboundEvent',
            response: 'InboundResponse',
            successStatuses: [200, 202],
            errorCodes: ['CONFLICT', 'INTERNAL_ERROR', 'INVALID_INPUT', 'MISSING_REQUIRED_FIELD', 'NOT_FOUND', 'PAYLOAD_TOO_LARGE', 'RATE_LIMITED', 'SERVICE_UNAVAILABLE', 'UNAUTHORIZED', 'VALIDATION_ERROR'],
        );
    }

    /** @return array<string, Operation> By operationId. */
    public static function all(): array
    {
        return [
            'getConsentPoint' => self::getConsentPoint(),
            'getConsentStatus' => self::getConsentStatus(),
            'recordConsent' => self::recordConsent(),
            'sendInboundEvent' => self::sendInboundEvent(),
        ];
    }
}
