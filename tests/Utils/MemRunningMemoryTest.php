<?php

namespace BlueFission\Tests\Utils;

use BlueFission\Utils\Mem;
use BlueFission\Utils\MemorySerializable;
use BlueFission\Utils\SmartSerializable;
use PHPUnit\Framework\TestCase;

class MemorySerializableProbe implements MemorySerializable
{
    use SmartSerializable;

    public int $counter = 0;

    protected function exportMemoryState(): array
    {
        return ['counter' => $this->counter];
    }

    protected function importMemoryState(array $snapshot): void
    {
        $this->counter = (int) ($snapshot['counter'] ?? 0);
    }
    public function testSmartSerializableUsesExplicitProjectionAndCanRestoreIt(): void
    {
        Mem::up();
        $participant = new MemorySerializableProbe();
        $participant->counter = 42;

        self::assertTrue(Mem::remember('participant', $participant));
        $participant->counter = 0;
        self::assertTrue(Mem::restoreInto('participant', $participant));
        self::assertSame(42, $participant->counter);
    }

}

class MemRunningMemoryTest extends TestCase
{
    protected function setUp(): void
    {
        Mem::down(true);
        Mem::configureMemory([
            'max_entries' => null,
            'max_bytes' => null,
            'max_age' => null,
            'ttl' => null,
        ]);
        Mem::memoryStorage(null);
    }

    protected function tearDown(): void
    {
        Mem::down(true);
        Mem::configureMemory([
            'max_entries' => null,
            'max_bytes' => null,
            'max_age' => null,
            'ttl' => null,
        ]);
    }

    public function testRunningMemoryIsInactiveAndHasNoSideEffectsByDefault(): void
    {
        self::assertFalse(Mem::active());
        self::assertFalse(Mem::remember('ignored', ['value' => 1]));
        self::assertNull(Mem::recall('ignored'));
        self::assertSame(0, Mem::memoryCount());
    }

    public function testSnapshotsAreRetainedIndefinitelyWithoutConfiguredLimits(): void
    {
        Mem::up();
        self::assertTrue(Mem::remember('request:one', ['context' => ['request_id' => 'r-1']]));
        Mem::maintainMemory(microtime(true) + 86400);
        self::assertSame(['context' => ['request_id' => 'r-1']], Mem::recall('request:one'));
        self::assertSame(1, Mem::memoryCount());
    }

    public function testEntryAndByteBudgetsEvictLowestPriorityThenDeepestAndOldest(): void
    {
        Mem::up(['max_entries' => 2]);
        Mem::remember('low', ['payload' => str_repeat('a', 20)], ['priority' => 0, 'depth' => 0]);
        Mem::remember('high', ['payload' => 'kept'], ['priority' => 10, 'depth' => 0]);
        Mem::remember('deep', ['payload' => 'removed'], ['priority' => 0, 'depth' => 4]);

        self::assertNull(Mem::recall('deep'));
        self::assertNotNull(Mem::recall('high'));
        self::assertNotNull(Mem::recall('low'));

        Mem::configureMemory(['max_bytes' => 1]);
        self::assertSame(0, Mem::memoryCount());
    }

    public function testAgeAndTtlPoliciesCanBeAppliedExplicitly(): void
    {
        Mem::up(['max_age' => 10]);
        Mem::remember('aged', ['value' => 1]);
        Mem::maintainMemory(microtime(true) + 11);
        self::assertNull(Mem::recall('aged'));

        Mem::configureMemory(['max_age' => null, 'ttl' => 10]);
        Mem::remember('idle', ['value' => 2]);
        Mem::maintainMemory(microtime(true) + 11);
        self::assertNull(Mem::recall('idle'));
    }

    public function testDeactivationPreservesSnapshotsUnlessClearingIsRequested(): void
    {
        Mem::up();
        Mem::remember('retained', ['value' => 3]);
        Mem::down();

        self::assertSame(1, Mem::memoryCount());
        self::assertNull(Mem::recall('retained'));

        Mem::up();
        self::assertSame(['value' => 3], Mem::recall('retained'));
        Mem::down(true);
        self::assertSame(0, Mem::memoryCount());
    }
}
