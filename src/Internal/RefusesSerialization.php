<?php

declare(strict_types=1);

namespace IQWorks\ConsentIQ\Internal;

/**
 * A client holds credentials and a live transport, so it is built from configuration, never stored.
 *
 * @internal
 */
trait RefusesSerialization
{
    /** @return array<string, mixed> */
    public function __serialize(): array
    {
        throw new \LogicException(static::class . ' cannot be serialized: build it again from your configuration');
    }

    /** @param array<string, mixed> $data */
    public function __unserialize(array $data): void
    {
        throw new \LogicException(static::class . ' cannot be unserialized: build it again from your configuration');
    }
}
