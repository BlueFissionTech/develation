<?php

namespace BlueFission\Utils;

/**
 * Explicit, portable state projection for the optional running-memory fixture.
 *
 * Implementations decide which state is safe and meaningful to retain. This
 * contract does not imply native object serialization or persistence.
 */
interface MemorySerializable
{
    public function memorySnapshot(): array;

    public function restoreMemorySnapshot(array $snapshot): static;
}
