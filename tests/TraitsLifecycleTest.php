<?php

namespace BlueFission\Tests;

use BlueFission\Obj;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\State;
use PHPUnit\Framework\TestCase;

class TraitsLifecycleTest extends TestCase
{
    public function testDispatchesInitializationAndFinalizationAreIdempotent(): void
    {
        $dispatcher = new class implements IDispatcher {
            use Dispatches;
        };

        $dispatcher->initializeDispatches();
        $dispatcher->initializeDispatches();

        $unloads = 0;
        $dispatcher->behavior(new Event(Event::UNLOAD), function () use (&$unloads): void {
            $unloads++;
        });

        $dispatcher->finalizeDispatches();
        $dispatcher->finalizeDispatches();

        self::assertSame(1, $unloads);
    }

    public function testBehavesInitializationAndFinalizationAreIdempotent(): void
    {
        $object = new LifecycleObjFixture();

        $object->initializeBehaves();
        $object->initializeBehaves();

        self::assertSame(1, $object->initializations);
        self::assertSame(1, $object->loads);

        $object->finalizeBehaves();
        $object->finalizeBehaves();
        $object->initializeBehaves();

        self::assertSame(1, $object->initializations);
        self::assertSame(1, $object->loads);
        self::assertSame(1, $object->finalized);
        self::assertSame(1, $object->unloads);
        self::assertFalse($object->is(State::FINALIZING));
    }

    public function testBehavesFinalizationOrdersFinalizedBeforeUnload(): void
    {
        $object = new LifecycleObjFixture();

        $object->finalizeBehaves();

        self::assertSame([Event::FINALIZED, Event::UNLOAD], $object->shutdownEvents);
    }
}

class LifecycleObjFixture extends Obj
{
    public int $initializations = 0;
    public int $loads = 0;
    public int $finalized = 0;
    public int $unloads = 0;
    public array $shutdownEvents = [];

    // Isolate Behaves from Obj's separate property initialization, which
    // also emits LOAD as part of the property lifecycle.
    protected function initializeProperties(): void
    {
    }

    protected function init()
    {
        $this->initializations++;
        parent::init();

        $this->behavior(new Event(Event::LOAD), function (): void {
            $this->loads++;
        });
        $this->behavior(new Event(Event::FINALIZED), function (): void {
            $this->finalized++;
            $this->shutdownEvents[] = Event::FINALIZED;
        });
        $this->behavior(new Event(Event::UNLOAD), function (): void {
            $this->unloads++;
            $this->shutdownEvents[] = Event::UNLOAD;
        });
    }
}
