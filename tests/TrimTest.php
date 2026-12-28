<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Tests;

use IQWorks\ConsentIQ\Generated\WebhookVerificationFailure;
use IQWorks\ConsentIQ\IdentityToken;
use IQWorks\ConsentIQ\Internal\Support;
use IQWorks\ConsentIQ\Webhook;
use IQWorks\ConsentIQ\WebhookVerificationError;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

final class TrimTest extends TestCase
{
    public function testTrimsWhatJavaScriptTrims(): void
    {
        $edges = "\t\n\v\f\r \u{00A0}\u{1680}\u{2000}\u{2005}\u{200A}\u{2028}\u{2029}\u{202F}\u{205F}\u{3000}\u{FEFF}";
        $this->assertSame("a \t b", Support::jsTrim("{$edges}a \t b{$edges}"));
    }

    public function testKeepsWhatJavaScriptKeeps(): void
    {
        $this->assertSame("\u{0085}a\u{200B}", Support::jsTrim(" \u{0085}a\u{200B} "));
        $this->assertSame("a\nb", Support::jsTrim("a\nb"));
    }

    public function testAStringOfSpacesOrNothingTrimsToEmpty(): void
    {
        $this->assertSame('', Support::jsTrim(" \t\u{3000}"));
        $this->assertSame('', Support::jsTrim(''));
    }

    public function testTrimsEachCharacterOfTheSpaceClassAndNoOther(): void
    {
        $class = '/^[' . Support::JS_SPACE . ']$/u';
        $wrong = [];
        for ($cp = 0; $cp <= 0xFFFF; $cp++) {
            if ($cp >= 0xD800 && $cp <= 0xDFFF) {
                continue;
            }
            $char = (string) mb_chr($cp, 'UTF-8');
            $space = preg_match($class, $char) === 1;
            if (Support::jsTrim("a{$char}") !== ($space ? 'a' : "a{$char}")
                || Support::jsTrim("{$char}a") !== ($space ? 'a' : "{$char}a")) {
                $wrong[] = sprintf('U+%04X', $cp);
            }
        }
        $this->assertSame([], $wrong);
    }

    public function testAHugeRunOfTrailingSpacesStillTrims(): void
    {
        $this->assertSame('x', Support::jsTrim('x' . str_repeat(' ', 5000000)));
        $this->assertSame('x', Support::jsTrim(str_repeat("\u{3000}", 1000000) . 'x' . str_repeat("\u{3000}", 1000000)));
    }

    public function testReturnsNullForTextThatIsNotUtf8(): void
    {
        $this->assertNull(Support::jsTrim("a\xFFb"));
    }

    /**
     * A long run of spaces between two other characters made the old /[space]+$/ trim take quadratic time when the
     * PCRE JIT is off, as some hosts set it. A separate process, so no pattern compiled with the JIT is cached.
     */
    #[RunInSeparateProcess]
    public function testALongRunOfSpacesIsQuickWithoutTheJit(): void
    {
        ini_set('pcre.jit', '0');
        $spaces = 'a' . str_repeat("\t", 100000) . 'x';

        $start = microtime(true);
        try {
            IdentityToken::normalizeIdentifier($spaces);
            $this->fail('normalizeIdentifier accepted a run of tabs');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('E.164', $e->getMessage());
        }
        try {
            Webhook::verify('{}', "t=1800000000,v1={$spaces}", 'whsec_unit', 300, 1800000000);
            $this->fail('verify accepted a run of tabs as a signature');
        } catch (WebhookVerificationError $e) {
            $this->assertSame(WebhookVerificationFailure::MalformedSignature, $e->reason);
        }
        $this->assertLessThan(1.0, microtime(true) - $start, 'trimming a long run of spaces took too long');
    }
}
