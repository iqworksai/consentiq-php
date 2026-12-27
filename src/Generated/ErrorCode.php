<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** Every errorCode the endpoints here send. Each operation lists its own under x-error-codes. */
enum ErrorCode: string
{
    case CaptchaFailed = 'CAPTCHA_FAILED';
    case CaptchaRequired = 'CAPTCHA_REQUIRED';
    case Conflict = 'CONFLICT';
    case Forbidden = 'FORBIDDEN';
    case IdentityNotVerified = 'IDENTITY_NOT_VERIFIED';
    case InternalError = 'INTERNAL_ERROR';
    case InvalidInput = 'INVALID_INPUT';
    case MissingRequiredField = 'MISSING_REQUIRED_FIELD';
    case NotFound = 'NOT_FOUND';
    case OriginNotAllowed = 'ORIGIN_NOT_ALLOWED';
    case PayloadTooLarge = 'PAYLOAD_TOO_LARGE';
    case RateLimited = 'RATE_LIMITED';
    case ServiceUnavailable = 'SERVICE_UNAVAILABLE';
    case Unauthorized = 'UNAUTHORIZED';
    case ValidationError = 'VALIDATION_ERROR';
}
