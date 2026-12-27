<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Internal;

/**
 * Holds a key or secret inside a closure, which var_export(), json_encode() and the debug functions do
 * not look into, and refuses serialization.
 *
 * @internal
 */
final class Secret
{
    private readonly \Closure $value;

    public function __construct(#[\SensitiveParameter] string $value)
    {
        $this->value = static fn (): string => $value;
    }

    public function reveal(): string
    {
        return ($this->value)();
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['value' => '[redacted]'];
    }

    /** @return array<string, mixed> */
    public function __serialize(): array
    {
        throw new \LogicException('A ConsentIQ key or secret cannot be serialized');
    }

    /** @param array<string, mixed> $data */
    public function __unserialize(array $data): void
    {
        throw new \LogicException('A ConsentIQ key or secret cannot be unserialized');
    }
}
