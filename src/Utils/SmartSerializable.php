<?php

namespace BlueFission\Utils;

/**
 * Small adapter for classes that define their own portable memory projection.
 *
 * Consumers implement exportMemoryState() and importMemoryState() to select
 * the exact fields that may cross a memory snapshot boundary.
 */
trait SmartSerializable
{
    abstract protected function exportMemoryState(): array;

    abstract protected function importMemoryState(array $snapshot): void;

    public function memorySnapshot(): array
    {
        return $this->exportMemoryState();
    }

    public function restoreMemorySnapshot(array $snapshot): static
    {
        $this->importMemoryState($snapshot);
        return $this;
    }
}
