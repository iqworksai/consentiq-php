<?php

// Code generated from the ConsentIQ OpenAPI spec. DO NOT EDIT.

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Generated;

/** A machine-readable error value some answers carry in place of prose. captcha_required: show a captcha and send the same request again with captchaToken. */
enum ErrorReason: string
{
    case CaptchaRequired = 'captcha_required';
}
