<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Behavioral\Behaves;
use BlueFission\Behavioral\IBehavioral;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Prototypes\Activity;
use BlueFission\Prototypes\Phase;
use BlueFission\Prototypes\RunsRoutines;
use PHPUnit\Framework\TestCase;

final class RunsRoutinesTest extends TestCase
{
    public function testBehavioralObjectRunsAnActivityRoutineThroughItsDispatcher(): void
    {
        $runner = new RoutineRunner();
        $activity = new Activity('publish');
        $activity->addBehavior(new Behavior('validate'))
            ->addBehavior(new Behavior('persist'));

        $observed = [];
        foreach (['validate', 'persist'] as $name) {
            $runner->behavior(new Behavior($name), function ($behavior) use (&$observed): void {
                $observed[] = $behavior->name();
            });
        }

        $runner->runRoutines($activity);

        $this->assertSame(['validate', 'persist'], $observed);
    }

    public function testConcurrentRoutineDispatchesAllMembersWithoutCompletionCoordination(): void
    {
        $runner = new RoutineRunner();
        $activity = new Activity('parallel', compositionMode: Activity::CONCURRENT_MODE);
        $activity->addBehavior(new Behavior('fetch'))
            ->addBehavior(new Behavior('index'));

        $observed = [];
        foreach (['fetch', 'index'] as $name) {
            $runner->behavior(new Behavior($name), function ($behavior) use (&$observed): void {
                $observed[] = $behavior->name();
            });
        }

        $runner->runRoutines($activity);

        $this->assertEqualsCanonicalizing(['fetch', 'index'], $observed);
    }

    public function testConcurrentRoutineUsesTheBatchDispatchExtensionPoint(): void
    {
        $runner = new BatchRoutineRunner();
        $activity = new Activity('parallel', compositionMode: Activity::CONCURRENT_MODE);
        $activity->addBehavior(new Behavior('fetch'))
            ->addBehavior(new Behavior('index'));

        $runner->runRoutines($activity);

        $this->assertSame([['fetch', 'index']], $runner->batches);
    }

    public function testNestedActivitiesAreExpandedByTheExecutingObject(): void
    {
        $runner = new RoutineRunner();
        $nested = new Activity('prepare');
        $nested->addBehavior(new Behavior('normalize'));

        $outer = new Activity('publish');
        $outer->addBehavior($nested)
            ->addBehavior(new Behavior('persist'));

        $observed = [];
        foreach (['prepare', 'normalize', 'persist'] as $name) {
            $runner->behavior(new Behavior($name), function ($behavior) use (&$observed): void {
                $observed[] = $behavior->name();
            });
        }

        $runner->runRoutines($outer);

        $this->assertSame(['prepare', 'normalize', 'persist'], $observed);
    }

    public function testPhaseRoutineRunsOnlyWhileItsStateIsActive(): void
    {
        $runner = new RoutineRunner();
        $phase = new Phase('execute', State::RUNNING);
        $phase->addBehavior(new Behavior('transform'));

        $observed = [];
        $runner->behavior(new Behavior('transform'), function ($behavior) use (&$observed): void {
            $observed[] = $behavior->name();
        });

        $runner->runRoutines($phase);
        $this->assertSame([], $observed);

        $runner->perform(State::RUNNING);
        $runner->runRoutines($phase);

        $this->assertSame(['transform'], $observed);
    }

    public function testNestedPhaseRoutineRunsOnlyWhenItsStateIsActive(): void
    {
        $runner = new RoutineRunner();
        $phase = new Phase('execute', State::RUNNING);
        $phase->addBehavior(new Behavior('transform'));

        $activity = new Activity('workflow');
        $activity->addBehavior($phase);

        $observed = [];
        $runner->behavior(new Behavior('transform'), function ($behavior) use (&$observed): void {
            $observed[] = $behavior->name();
        });

        $runner->runRoutines($activity);
        $this->assertSame([], $observed);

        $runner->perform(State::RUNNING);
        $runner->runRoutines($activity);

        $this->assertSame(['transform'], $observed);
    }

    public function testRoutineExecutionDoesNotMutateBehaviorDefinitions(): void
    {
        $runner = new RoutineRunner();
        $definition = new Behavior('inspect');
        $activity = new Activity('inspect.activity');
        $activity->addBehavior($definition);

        $received = null;
        $runner->behavior(new Behavior('inspect'), function ($behavior) use (&$received): void {
            $received = $behavior;
        });

        $runner->runRoutines($activity);

        $this->assertNotSame($definition, $received);
        $this->assertNull($definition->target);
        $this->assertNull($definition->context);
    }

    public function testNonRoutineBehaviorCannotBeRunAsARoutine(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new RoutineRunner())->runRoutines(new Behavior('ordinary'));
    }
}

class RoutineRunner implements IBehavioral, IDispatcher
{
    use Behaves, RunsRoutines;

    public function __construct()
    {
        $this->initializeBehaves();
    }
}


final class BatchRoutineRunner extends RoutineRunner
{

    public array $batches = [];

    protected function dispatchRoutineBatch(array $behaviors, array $args = []): void
    {
        $this->batches[] = array_map(
            static fn (Behavior $behavior): string => $behavior->name(),
            $behaviors
        );

        parent::dispatchRoutineBatch($behaviors, $args);
    }
}
