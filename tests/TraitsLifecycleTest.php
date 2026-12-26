<?php

namespace BlueFission\Tests;

use BlueFission\Obj;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\IConfigurable;
use BlueFission\Behavioral\Configurable;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Action;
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
        self::assertSame(Event::INITIALIZED, $events[0][1]->when->name());
        self::assertSame('Dispatcher capability initialized.', $events[0][1]->info);
        self::assertSame($dispatcher, $events[0][1]->src);

        self::assertSame(Event::FINALIZED, $events[1][0]);
        self::assertSame('dispatches', $events[1][1]->data['capability']);
        self::assertSame('finalized', $events[1][1]->data['stage']);
        self::assertSame(Event::FINALIZED, $events[1][1]->when->name());
        self::assertSame('Dispatcher capability finalized.', $events[1][1]->info);
        self::assertSame($dispatcher, $events[1][1]->src);
    }

    public function testBehavioralInitializationFailureCannotBeRetried(): void
    {
        $object = new class implements IDispatcher, \\BlueFission\\Behavioral\\IBehavioral {
            use \\BlueFission\\Behavioral\\Behaves;

            public int $initCalls = 0;

            protected function init(): void
            {
                $this->initCalls++;
                throw new \\RuntimeException('Initialization failed.');
            }
        };

        try {
            $object->initializeBehaves();
            self::fail('Initialization failure should propagate.');
        } catch (\\RuntimeException $exception) {
            self::assertSame('Initialization failed.', $exception->getMessage());
        }

        self::assertSame(1, $object->initCalls);

        $this->expectException(\\LogicException::class);
        $object->initializeBehaves();
    }

    public function testBehavioralFinalizationFailureStillFinalizesDispatchesExactlyOnce(): void
    {
        $object = new Obj();
        $behaviorFinalized = 0;
        $dispatchesFinalized = 0;

        $object->behavior(new Event(Event::FINALIZED), function ($behavior, $meta) use (&$behaviorFinalized, &$dispatchesFinalized): void {
            $capability = $meta->data['capability'] ?? null;

            if ($capability === 'behaves') {
                $behaviorFinalized++;
                throw new \\RuntimeException('Behavioral finalization failed.');
            }

            if ($capability === 'dispatches') {
                $dispatchesFinalized++;
            }
        });

        try {
            $object->finalizeBehaves();
            self::fail('Behavioral finalization failure should propagate.');
        } catch (\\RuntimeException $exception) {
            self::assertSame('Behavioral finalization failed.', $exception->getMessage());
        }

        $object->finalizeBehaves();

        self::assertSame(1, $behaviorFinalized);
        self::assertSame(1, $dispatchesFinalized);
    }

    public function testBehavesAndPropertiesInitializationAreDistinctAndIdempotent(): void
    {
        $object = new LifecycleObjFixture();

        $object->initializeBehaves();
        $object->initializeBehaves();
        $object->reinitializeProperties();

        self::assertSame(1, $object->initializations);
        self::assertCount(2, $object->initializedEvents);
        self::assertSame('behaves', $object->initializedEvents[0]->data['capability']);
        self::assertSame('initialized', $object->initializedEvents[0]->data['stage']);
        self::assertSame(Event::INITIALIZED, $object->initializedEvents[0]->when->name());
        self::assertSame('Behavioral capability initialized.', $object->initializedEvents[0]->info);
        self::assertSame('properties', $object->initializedEvents[1]->data['capability']);
        self::assertSame('initialized', $object->initializedEvents[1]->data['stage']);
        self::assertSame(Event::INITIALIZED, $object->initializedEvents[1]->when->name());
        self::assertSame('Property storage initialized.', $object->initializedEvents[1]->info);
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
            ['capability' => 'behaves', 'stage' => 'finalized', 'info' => 'Behavioral capability finalized.'],
            ['capability' => 'dispatches', 'stage' => 'finalized', 'info' => 'Dispatcher capability finalized.'],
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


    public function testStateTransitionsCarryBeforeAndAfterMetadata(): void
    {
        $object = new Obj();
        $transitions = [];

        $object->behavior(new Event(Event::STATE_CHANGED), function ($behavior, $meta) use (&$transitions): void {
            $transitions[] = $meta;
        });

        $object->perform(State::RUNNING);

        self::assertCount(1, $transitions);
        self::assertSame(Event::STATE_CHANGED, $transitions[0]->when->name());
        self::assertContains(State::DRAFT, $transitions[0]->data['from']);
        self::assertSame(State::RUNNING, $transitions[0]->data['to']);
        self::assertSame(State::RUNNING, $transitions[0]->data['initiated_by']);
        self::assertSame('changed', $transitions[0]->data['stage']);
        self::assertSame($object, $transitions[0]->src);
        self::assertTrue($object->is(State::RUNNING));

        $object->halt(State::RUNNING);

        self::assertCount(2, $transitions);
        self::assertSame([State::DRAFT, State::RUNNING], $transitions[1]->data['from']);
        self::assertSame([State::DRAFT], $transitions[1]->data['to']);
        self::assertSame('state_halt', $transitions[1]->data['operation']);
        self::assertFalse($object->is(State::RUNNING));
    }

    public function testActionIntentEmitsCompletionAndTransitionsState(): void
    {
        $object = new Obj();
        $events = [];
        $object->behavior(new Event(Event::ACTION_INITIATED), function ($behavior, $meta) use (&$events): void {
            $events[] = [$behavior->name(), $meta];
        });
        $object->behavior(new Event(Event::ACTION_PERFORMED), function ($behavior, $meta) use (&$events): void {
            $events[] = [$behavior->name(), $meta];
        });
        $object->behavior(new Action(Action::RUN), function ($behavior, $meta) use (&$events): void {
            $events[] = ['handler', $meta];
        });

        $object->perform(Action::RUN, new Meta(data: ['source' => 'test']));

        self::assertSame(Event::ACTION_INITIATED, $events[0][0]);
        self::assertSame(Action::RUN, $events[0][1]->data['action']);
        self::assertSame('initiated', $events[0][1]->data['stage']);
        self::assertSame('handler', $events[1][0]);
        self::assertSame(Event::ACTION_PERFORMED, $events[2][0]);
        self::assertSame(Action::RUN, $events[2][1]->data['action']);
        self::assertSame('completed', $events[2][1]->data['stage']);
        self::assertFalse($object->is(State::PERFORMING_ACTION));
        self::assertTrue($object->is(State::ACTION_COMPLETED));
        self::assertFalse($object->is(Action::RUN));
    }

    public function testActionWithoutHandlerCompletesAsHostOwnedOperation(): void
    {
        $object = new Obj();
        $completed = [];

        $object->behavior(new Event(Event::ACTION_PERFORMED), function ($behavior, $meta) use (&$completed): void {
            $completed[] = $meta;
        });

        $object->perform(Action::STOP);

        self::assertCount(1, $completed);
        self::assertSame(Action::STOP, $completed[0]->data['action']);
        self::assertSame('completed', $completed[0]->data['stage']);
        self::assertFalse($object->is(State::PERFORMING_ACTION));
        self::assertTrue($object->is(State::ACTION_COMPLETED));
        self::assertFalse($object->is(State::ERROR_STATE));
    }

    public function testActionHandlerFailureEmitsFailureAndDoesNotReportCompletion(): void
    {
        $object = new Obj();
        $failures = [];
        $completed = 0;

        $object->behavior(new Action(Action::STOP), function (): void {
            throw new \RuntimeException('Action handler failed.');
        });
        $object->behavior(new Event(Event::ACTION_FAILED), function ($behavior, $meta) use (&$failures): void {
            $failures[] = $meta;
            self::assertSame(Action::STOP, $meta->data['action']);
            self::assertSame('failed', $meta->data['stage']);
            self::assertSame(\RuntimeException::class, $meta->data['exception']);
        });
        $object->behavior(new Event(Event::ACTION_PERFORMED), function () use (&$completed): void {
            $completed++;
        });

        try {
            $object->perform(Action::STOP);
            self::fail('A failing action handler must propagate its exception.');
        } catch (\RuntimeException $exception) {
            self::assertSame('Action handler failed.', $exception->getMessage());
        }

        self::assertCount(1, $failures);
        self::assertSame(0, $completed);
        self::assertFalse($object->is(State::PERFORMING_ACTION));
        self::assertTrue($object->is(State::ERROR_STATE));
    }

    public function testDrawablePropertiesAddedAfterParentInitializationAreValueObjects(): void
    {
        $caret = new \BlueFission\Cli\Output\Components\Caret();

        self::assertInstanceOf(\BlueFission\IVal::class, $caret->x);
        self::assertInstanceOf(\BlueFission\IVal::class, $caret->width);
        self::assertSame(0, $caret->x->val());
        self::assertSame(1, $caret->width->val());
    }

    public function testConfigurableInitializationEmitsCapabilityMetadataOnce(): void
    {
        $object = new LifecycleConfigurableFixture();

        self::assertCount(1, $object->initializedEvents);
        self::assertSame('configurable', $object->initializedEvents[0]->data['capability']);
        self::assertSame('initialized', $object->initializedEvents[0]->data['stage']);
        self::assertSame(Event::INITIALIZED, $object->initializedEvents[0]->when->name());
        self::assertSame('Configuration capability initialized.', $object->initializedEvents[0]->info);
        self::assertSame($object, $object->initializedEvents[0]->src);
        // Capability initialization does not end the host object's draft phase.
        self::assertTrue($object->is(State::DRAFT));
        self::assertFalse($object->is(State::NORMAL));
    }
}

class LifecycleObjFixture extends Obj
{
    public int $initializations = 0;
    public int $loads = 0;
    public int $unloads = 0;
    public array $initializedEvents = [];

    public function reinitializeProperties(): void
    {
        $this->initializeProperties();
    }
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
                    'info' => $meta->info,
                ];
            }
        });
    }
}

class LifecycleConfigurableFixture extends Obj implements IConfigurable
{
    use Configurable;

    protected array $_defaults = ['mode' => 'safe'];

    public array $initializedEvents = [];

    public function __construct()
    {
        parent::__construct();

        $this->behavior(new Event(Event::INITIALIZED), function ($behavior, $meta = null): void {
            if ($meta instanceof Meta && ($meta->data['capability'] ?? null) === 'configurable') {
                $this->initializedEvents[] = $meta;
            }
        });

        $this->initializeConfigurable();
        $this->initializeConfigurable();
    }
}
