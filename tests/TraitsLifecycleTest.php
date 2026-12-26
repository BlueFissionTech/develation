<?php

namespace BlueFission\Tests;

use BlueFission\Obj;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Handler;
use BlueFission\Behavioral\Behaviors\HandlerCollection;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Behaviors\State;
use PHPUnit\Framework\TestCase;

class TraitsLifecycleTest extends TestCase
{
    public function testDispatchesInitializationAndFinalizationAreIdempotentAndDescribed(): void
    {
        $events = [];
        $handlers = new HandlerCollection();
        $handlers->add(new Handler(new Event(Event::INITIALIZED), function ($behavior, $meta) use (&$events): void {
            $events[] = [$behavior->name(), $meta];
        }));
        $handlers->add(new Handler(new Event(Event::FINALIZED), function ($behavior, $meta) use (&$events): void {
            $events[] = [$behavior->name(), $meta];
        }));

        $dispatcher = new class implements IDispatcher {
            use Dispatches;
        };

        $dispatcher->initializeDispatches($handlers);
        $dispatcher->initializeDispatches($handlers);
        $dispatcher->finalizeDispatches();
        $dispatcher->finalizeDispatches();

        self::assertCount(2, $events);
        self::assertSame(Event::INITIALIZED, $events[0][0]);
        self::assertSame('dispatches', $events[0][1]->data['capability']);
        self::assertSame('initialized', $events[0][1]->data['stage']);
        self::assertSame($dispatcher, $events[0][1]->src);

        self::assertSame(Event::FINALIZED, $events[1][0]);
        self::assertSame('dispatches', $events[1][1]->data['capability']);
        self::assertSame('finalized', $events[1][1]->data['stage']);
        self::assertSame($dispatcher, $events[1][1]->src);
    }

    public function testBehavesAndPropertiesInitializationAreDistinctAndIdempotent(): void
    {
        $object = new LifecycleObjFixture();

        $object->initializeBehaves();
        $object->initializeBehaves();
        $object->initializeProperties();

        self::assertSame(1, $object->initializations);
        self::assertCount(2, $object->initializedEvents);
        self::assertSame('behaves', $object->initializedEvents[0]->data['capability']);
        self::assertSame('initialized', $object->initializedEvents[0]->data['stage']);
        self::assertSame('properties', $object->initializedEvents[1]->data['capability']);
        self::assertSame('initialized', $object->initializedEvents[1]->data['stage']);
        self::assertSame($object, $object->initializedEvents[0]->src);
        self::assertSame($object, $object->initializedEvents[1]->src);
        self::assertSame(0, $object->loads);
    }

    public function testBehavesAndDispatchesFinalizationAreDistinctAndIdempotent(): void
    {
        $object = new LifecycleObjFixture();

        $object->finalizeBehaves();
        $object->finalizeBehaves();

        self::assertSame([
            ['capability' => 'behaves', 'stage' => 'finalized'],
            ['capability' => 'dispatches', 'stage' => 'finalized'],
        ], $object->shutdownEvents);
        self::assertSame(0, $object->unloads);
        self::assertFalse($object->is(State::FINALIZING));
    }

    public function testLoadAndUnloadAreNotAliasesForInitializationAndFinalization(): void
    {
        $object = new LifecycleObjFixture();

        self::assertSame(0, $object->loads);
        self::assertSame(0, $object->unloads);

        $object->finalizeBehaves();

        self::assertSame(0, $object->unloads);
    }
}

class LifecycleObjFixture extends Obj
{
    public int $initializations = 0;
    public int $loads = 0;
    public int $unloads = 0;
    public array $initializedEvents = [];
    public array $shutdownEvents = [];

    protected function init()
    {
        $this->initializations++;
        parent::init();

        $this->behavior(new Event(Event::LOAD), function (): void {
            $this->loads++;
        });
        $this->behavior(new Event(Event::UNLOAD), function (): void {
            $this->unloads++;
        });
        $this->behavior(new Event(Event::INITIALIZED), function ($behavior, $meta = null): void {
            if ($meta instanceof Meta) {
                $this->initializedEvents[] = $meta;
            }
        });
        $this->behavior(new Event(Event::FINALIZED), function ($behavior, $meta = null): void {
            if ($meta instanceof Meta) {
                $this->shutdownEvents[] = [
                    'capability' => $meta->data['capability'] ?? null,
                    'stage' => $meta->data['stage'] ?? null,
                ];
            }
        });
    }
}
