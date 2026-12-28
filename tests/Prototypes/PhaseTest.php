<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Prototypes\Activity;
use BlueFission\Prototypes\Phase;
use PHPUnit\Framework\TestCase;

final class PhaseTest extends TestCase
{
    public function testPhaseIsABehaviorWithAnExplicitState(): void
    {
        $phase = new Phase('execute', State::RUNNING);

        $this->assertInstanceOf(Behavior::class, $phase);
        $this->assertNotInstanceOf(Activity::class, $phase);
        $this->assertSame(State::RUNNING, $phase->state()->name());
        $this->assertSame(State::RUNNING, $phase->phaseSnapshot()['state']);
        $this->assertSame(Phase::SEQUENCE_MODE, $phase->compositionMode());
    }

    public function testPhaseCarriesGenericContextValuesWithoutNormalizingLiveObjects(): void
    {
        $value = new \\stdClass();
        $value->color = 'blue';
        $phase = new Phase('observe', State::RUNNING);

        $phase->contextValue('subject', $value)
            ->contextValue('temperature', 21.5);

        $this->assertSame($value, $phase->contextValue('subject'));
        $this->assertSame(21.5, $phase->contextValue('temperature'));
        $this->assertSame('blue', $phase->phaseSnapshot()['context']['subject']->color);
    }

    public function testPhaseAcceptsAndPreservesAStateObject(): void
    {
        $state = new State(State::PROCESSING);
        $phase = new Phase('transform', $state);

        $this->assertSame($state, $phase->state());
    }

    public function testPhaseStateCanBeReplaced(): void
    {
        $phase = new Phase('prepare', State::INITIALIZING);
        $state = new State(State::RUNNING);
        $phase->state($state);

        $this->assertSame($state, $phase->state());
    }

    public function testPhaseComposesBehaviorsIntoARoutine(): void
    {
        $phase = new Phase('execute', State::RUNNING);
        $phase->addBehavior(new Behavior('transform'))
            ->addBehavior(new Behavior('persist'));

        $snapshot = $phase->phaseSnapshot();

        $this->assertSame(2, $phase->behaviorCount());
        $this->assertSame(['transform', 'persist'], array_column($snapshot['behaviors'], 'name'));
    }

    public function testPhaseRoutineCanBeConcurrent(): void
    {
        $phase = new Phase('execute', State::RUNNING, compositionMode: Phase::CONCURRENT_MODE);
        $phase->addBehavior(new Behavior('transform'))
            ->addBehavior(new Behavior('persist'));

        $this->assertSame(Phase::CONCURRENT_MODE, $phase->phaseSnapshot()['composition_mode']);
    }

    public function testPhaseCanContainNestedActivities(): void
    {
        $phase = new Phase('execute', State::RUNNING);
        $activity = new Activity('publish');
        $activity->addBehavior(new Behavior('write'));

        $phase->addBehavior($activity);

        $this->assertTrue($phase->hasBehavior('write', true));
        $this->assertSame('publish', $phase->phaseSnapshot()['behaviors']['publish']['name']);
    }

    public function testActivityCanContainPhaseAsAConstituentBehavior(): void
    {
        $activity = new Activity('workflow');
        $phase = new Phase('execute', State::RUNNING);
        $phase->addBehavior(new Behavior('transform'));

        $activity->addBehavior($phase);

        $this->assertTrue($activity->hasBehavior('transform', true));
        $this->assertSame(State::RUNNING, $activity->activitySnapshot()['behaviors']['execute']['state']);
    }
}
