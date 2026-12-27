<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Internal;

use InvalidArgumentException;
use JsonException;

/** @internal */
final class Support
{
    // ECMAScript's WhiteSpace and LineTerminator set, which JavaScript's trim() and \s use. NEL (U+0085) is not in it.
    public const JS_SPACE = '\x{0009}-\x{000D}\x{0020}\x{00A0}\x{1680}\x{2000}-\x{200A}\x{2028}\x{2029}\x{202F}\x{205F}\x{3000}\x{FEFF}';

    /** Trims as JavaScript's String.prototype.trim() does, or returns null for text that is not valid UTF-8. */
    public static function jsTrim(string $value): ?string
    {
        return preg_replace('/^[' . self::JS_SPACE . ']+|[' . self::JS_SPACE . ']+$/uD', '', $value);
    }

    // PHP's hash_hmac() signs with an empty key without complaint, and anyone can make that signature.
    public static function requireSecret(#[\SensitiveParameter] string $secret, string $name = 'secret'): void
    {
        if ($secret === '') {
            throw new InvalidArgumentException(
                "{$name} is required: it is empty, so check the environment variable it comes from"
            );
        }
    }

    // A CR or LF in a header value would let it add headers of its own.
    public static function requireHeaderValue(#[\SensitiveParameter] string $value, string $name): void
    {
        if (strpbrk($value, "\r\n") !== false) {
            throw new \InvalidArgumentException("{$name} cannot contain a line break");
        }
    }

    /** Maps a spec algorithm name such as HMAC-SHA256 to the name hash_hmac() takes. */
    public static function hmacAlgorithm(string $specName): string
    {
        $algorithm = strtolower((string) preg_replace('/^HMAC-/i', '', $specName));
        if (!in_array($algorithm, hash_hmac_algos(), true)) {
            throw new \LogicException("This PHP build cannot compute {$specName}");
        }
        return $algorithm;
    }

    public static function uuid(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }

    /** @param array<string, mixed> $value */
    public static function encodeJson(array $value): string
    {
        try {
            return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $e) {
            throw new InvalidArgumentException('The request could not be encoded as JSON: every string must be valid UTF-8', 0, $e);
        }
    }

    /**
     * Decodes a JSON object. Anything else, such as a list, a scalar or a proxy's HTML page, reads as null.
     *
     * @return array<string, mixed>|null
     */
    public static function decodeObject(string $text): ?array
    {
        try {
            // Decoded once as objects first, because an associative decode cannot tell {} from [].
            $value = json_decode($text, false, 512, JSON_THROW_ON_ERROR);
            if (!$value instanceof \stdClass) {
                return null;
            }
            /** @var array<string, mixed> $object */
            $object = json_decode($text, true, 512, JSON_THROW_ON_ERROR);
            return $object;
        } catch (JsonException) {
            return null;
        }
    }


    public static function isoTime(\DateTimeInterface|string|null $value): string
    {
        if (is_string($value)) {
            return $value;
        }
        $time = \DateTimeImmutable::createFromInterface($value ?? new \DateTimeImmutable())
            ->setTimezone(new \DateTimeZone('UTC'));
        return $time->format('Y-m-d\TH:i:s.v\Z');
    }
}
