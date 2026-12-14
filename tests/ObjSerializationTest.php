<?php

namespace BlueFission\Tests;

use BlueFission\Obj;
use BlueFission\Behavioral\Behaviors\Event;
use PHPUnit\Framework\TestCase;

/**
 * Covers trusted native serialization of Obj value state, independently of Mem.
 */
class ObjSerializationTest extends TestCase
{
    public function testFreshObjectRoundTripsThroughNativeSerialization(): void
    {
        $original = new Obj();
        $original->field('name', 'Ada')->field('count', 3);

        // This payload is produced locally, never supplied by an untrusted source.
        $serialized = serialize($original);
        $restored = unserialize($serialized);

        $this->assertInstanceOf(Obj::class, $restored);
        $this->assertSame('Ada', $restored->field('name'));
        $this->assertSame(3, $restored->field('count'));
    }

    public function testLegacySleepPayloadsRestoreSerializableArrayData(): void
    {
        $restored = (new \ReflectionClass(Obj::class))->newInstanceWithoutConstructor();
        $restored->__unserialize([
            '_data' => ['name' => 'Legacy'],
            '_type' => Obj::class,
        ]);

        $this->assertSame('Legacy', $restored->field('name'));
    }

    public function testRuntimeObserversCanBeReattachedAfterRoundTrip(): void
    {
        $original = new Obj();
        $original->when(Event::CHANGE, static function (): void {});
        $restored = unserialize(serialize($original));
        $changes = 0;

        $restored->when(Event::CHANGE, function () use (&$changes): void {
            $changes++;
        });
        $restored->field('name', 'Grace');

        $this->assertGreaterThan(0, $changes);
    }
}
