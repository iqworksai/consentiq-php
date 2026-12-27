<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ;

use IQWorks\ConsentIQ\Generated\Protocol;
use IQWorks\ConsentIQ\Internal\Support;

/** Signs the identity tokens ConsentIQ uses to trust who a person is. */
final class IdentityToken
{
    public const DEFAULT_TTL_SECONDS = Protocol::IDENTITY_TOKEN_DEFAULT_TTL_SECONDS;

    private const JS_SPACE = Support::JS_SPACE;
    private const PHONE_SEPARATORS = '/[' . self::JS_SPACE . '().-]/u';
    // Eight digits at least, so a number too short to be valid is refused as the server refuses it. Niue (+683)
    // and Tokelau (+690) have valid seven-digit numbers, which this refuses too: send those with identityToken.
    private const E164 = '/^\+[1-9]\d{7,14}$/D';
    private const EMAIL = '/^[^' . self::JS_SPACE . '@]+@[^' . self::JS_SPACE . '@]+\.[^' . self::JS_SPACE . '@]+$/uD';
    // Unicode's Cased property: the letter categories plus Other_Lowercase and Other_Uppercase, which PCRE has no class for.
    private const CASED = '/^[\p{Lu}\p{Ll}\p{Lt}\x{00AA}\x{00BA}\x{02B0}-\x{02B8}\x{02C0}\x{02C1}\x{02E0}-\x{02E4}\x{0345}\x{037A}\x{10FC}\x{1D2C}-\x{1D6A}\x{1D78}\x{1D9B}-\x{1DBF}\x{2071}\x{207F}\x{2090}-\x{209C}\x{2160}-\x{217F}\x{24B6}-\x{24E9}\x{2C7C}\x{2C7D}\x{A69C}\x{A69D}\x{A770}\x{A7F2}-\x{A7F4}\x{A7F8}\x{A7F9}\x{AB5C}-\x{AB5F}\x{AB69}\x{10780}\x{10783}-\x{10785}\x{10787}-\x{107B0}\x{107B2}-\x{107BA}\x{1E030}-\x{1E06D}\x{1F130}-\x{1F149}\x{1F150}-\x{1F169}\x{1F170}-\x{1F189}]$/u';
    private const CASE_IGNORABLE = '/^[\p{Mn}\p{Me}\p{Cf}\p{Lm}\p{Sk}\x{0027}\x{002E}\x{003A}\x{00B7}\x{0387}\x{055F}\x{05F4}\x{2018}\x{2019}\x{2024}\x{2027}\x{FE13}\x{FE52}\x{FE55}\x{FF07}\x{FF0E}\x{FF1A}]$/u';
    private const EMAIL_MAX_LENGTH = 254;

    /**
     * Normalizes an identifier the way ConsentIQ does before it checks a token, and refuses one the server
     * would refuse. An email is trimmed and lowercased, and must be a single address with a dot in its
     * domain. A phone number must already carry its country code, because the server's own phone parsing
     * cannot be reproduced here and a guess would sign a token the server refuses.
     *
     * @throws \InvalidArgumentException When ConsentIQ would refuse the identifier.
     */
    public static function normalizeIdentifier(string $identifier): string
    {
        $trimmed = Support::jsTrim($identifier);
        if ($trimmed === null) {
            throw new \InvalidArgumentException('An identifier must be valid UTF-8');
        }
        if (str_contains($trimmed, '@')) {
            if (self::utf16Length($trimmed) > self::EMAIL_MAX_LENGTH || preg_match(self::EMAIL, $trimmed) !== 1) {
                throw new \InvalidArgumentException('An email must be a single address such as person@example.com');
            }
            return self::lowercase($trimmed);
        }
        $phone = (string) preg_replace(self::PHONE_SEPARATORS, '', $trimmed);
        if (preg_match(self::E164, $phone) !== 1) {
            throw new \InvalidArgumentException(
                'A phone number must be in E.164 form with its country code, for example +919876543210'
            );
        }
        return $phone;
    }

    /**
     * A v2 identity token: `v2.<expiry>.<hex HMAC-SHA512 of "<identifier>:<consent point token>:<expiry>">`.
     *
     * @param string $identifier The person's email, or phone number in E.164 form such as +919876543210.
     * @param string $secret The property's identity secret, from the property's Credentials in ConsentIQ.
     * @param int $ttlSeconds How long the token stays valid, 1 to 3600 seconds.
     * @param int|null $now Unix seconds to count the expiry from; defaults to now.
     * @throws \InvalidArgumentException When the secret is empty, the TTL is out of range or the identifier would be refused.
     */
    public static function sign(
        string $identifier,
        string $consentPointToken,
        #[\SensitiveParameter] string $secret,
        int $ttlSeconds = self::DEFAULT_TTL_SECONDS,
        ?int $now = null,
    ): string {
        Support::requireSecret($secret);
        if ($ttlSeconds < Protocol::IDENTITY_TOKEN_TTL_SECONDS_MIN || $ttlSeconds > Protocol::IDENTITY_TOKEN_TTL_SECONDS_MAX) {
            throw new \InvalidArgumentException(sprintf(
                'ttlSeconds must be a whole number from %d to %d',
                Protocol::IDENTITY_TOKEN_TTL_SECONDS_MIN,
                Protocol::IDENTITY_TOKEN_TTL_SECONDS_MAX,
            ));
        }
        $exp = ($now ?? time()) + $ttlSeconds;
        $normalized = self::normalizeIdentifier($identifier);
        $mac = hash_hmac(
            Support::hmacAlgorithm(Protocol::IDENTITY_TOKEN_ALGORITHM),
            "{$normalized}:{$consentPointToken}:{$exp}",
            $secret,
        );
        return Protocol::IDENTITY_TOKEN_VERSION . ".{$exp}.{$mac}";
    }

    // Counted as the server counts it, in UTF-16 code units.
    private static function utf16Length(string $value): int
    {
        return (int) preg_match_all('/./su', $value) + (int) preg_match_all('/[\x{10000}-\x{10FFFF}]/u', $value);
    }

    /** Lowercases as JavaScript's toLowerCase() does, including the word-final sigma, which mb_strtolower() maps only from PHP 8.3. */
    private static function lowercase(string $email): string
    {
        $chars = preg_split('//u', $email, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false) {
            throw new \InvalidArgumentException('An identifier must be valid UTF-8');
        }
        foreach ($chars as $i => $char) {
            if ($char === "\u{03A3}" && self::isFinalSigma($chars, $i)) {
                $chars[$i] = "\u{03C2}";
            }
        }
        return mb_strtolower(implode('', $chars), 'UTF-8');
    }

    /**
     * Unicode's Final_Sigma condition: a cased letter comes before, and none after, skipping case-ignorable characters.
     *
     * @param list<string> $chars
     */
    private static function isFinalSigma(array $chars, int $at): bool
    {
        // Cased is checked first: a character can be both cased and case-ignorable, such as U+02B0.
        $before = false;
        for ($j = $at - 1; $j >= 0; $j--) {
            if (preg_match(self::CASED, $chars[$j]) === 1) {
                $before = true;
                break;
            }
            if (preg_match(self::CASE_IGNORABLE, $chars[$j]) !== 1) {
                break;
            }
        }
        if (!$before) {
            return false;
        }
        for ($j = $at + 1, $n = count($chars); $j < $n; $j++) {
            if (preg_match(self::CASED, $chars[$j]) === 1) {
                return false;
            }
            if (preg_match(self::CASE_IGNORABLE, $chars[$j]) !== 1) {
                return true;
            }
        }
        return true;
    }
}
