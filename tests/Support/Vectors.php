<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests\Support;

final class Vectors
{
    /** @return array<string, mixed> */
    public static function load(): array
    {
        $path = getenv('CONSENTIQ_SDK_VECTORS') ?: dirname(__DIR__, 2) . '/consentiq-sdk-tests/vectors/vectors.json';
        if (!is_file($path)) {
            throw new \RuntimeException("Conformance vectors not found at {$path}: check out iqworksai/consentiq-sdk-tests there or set CONSENTIQ_SDK_VECTORS");
        }
        $data = json_decode((string) file_get_contents($path), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new \RuntimeException("{$path} is not a JSON object");
        }
        /** @var array<string, mixed> $data */
        return $data;
    }
}
