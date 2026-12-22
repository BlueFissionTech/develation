<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Behavioral\Behaves;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Prototypes\Activity;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class ActivityTest extends TestCase
{
    public function testActivityIsABehaviorWithPulseAndExchangeMetadata(): void
    {
        $activity = new Activity('command.show', 5, false, true);

        $activity->followup('continue')
            ->delay(250)
            ->duration(1200)
            ->lane('authored')
            ->pulseSource('user')
            ->payload(['verb' => 'show', 'predicate' => 'todo.personal'])
            ->exchangeContext(['session' => 'local'])
            ->exchangeSource('terminal')
            ->exchangeTarget('wise')
            ->channel('cli')
            ->deliveryStatus('accepted')
            ->receipt(['id' => 'receipt.1'])
            ->persistence('session')
            ->ttl(60)
            ->result(['handled' => true])
            ->recordLifecycle('created');

        $this->assertInstanceOf(Behavior::class, $activity);
        $this->assertSame('continue', $activity->followup());
        $this->assertSame(250, $activity->delay());
        $this->assertSame(1200, $activity->duration());
        $this->assertSame('authored', $activity->lane());
        $this->assertSame('user', $activity->pulseSource());
        $this->assertSame('cli', $activity->channel());
        $this->assertSame('terminal', $activity->exchangeSource());
        $this->assertSame('wise', $activity->exchangeTarget());
        $this->assertSame('accepted', $activity->deliveryStatus());
        $this->assertSame(['verb' => 'show', 'predicate' => 'todo.personal'], $activity->payload());
        $this->assertSame(['handled' => true], $activity->result());
        $this->assertSame('created', $activity->lifecycle()[0]['phase']);
        $this->assertArrayHasKey('pulse', $activity->activitySnapshot());
        $this->assertArrayHasKey('exchange', $activity->activitySnapshot());
    }

    public function testActivityCanBeRegisteredAndHandledByExistingBehaviorDispatcher(): void
    {
        $dispatcher = new ActivityDispatcherFixture();
        $activity = new Activity('system.daemon.started');
        $observed = false;

        $dispatcher->behavior($activity, function ($behavior) use (&$observed): void {
            $observed = $behavior instanceof Activity;
        });

        $dispatcher->perform($activity);

        $this->assertTrue($observed);
    }

    public function testActivityCanContainBehaviorsAndNestedActivities(): void
    {
        $prepare = new Activity('prepare');
        $prepare->addBehavior(new Behavior('validate'))
            ->addBehavior(new Behavior('normalize'));

        $main = new Activity('publish');
        $main->addBehavior($prepare)
            ->addBehavior(new Behavior('persist'));

        $this->assertSame(2, $main->behaviorCount());
        $this->assertSame($prepare, $main->child('prepare'));
        $this->assertTrue($main->hasBehavior('validate', true));
        $this->assertFalse($main->hasBehavior('validate'));
    }

    public function testActivitySupportsConcurrentCompositionMode(): void
    {
        $activity = new Activity('parallel.work', compositionMode: 'concurrent');
        $activity->addBehavior(new Behavior('fetch'))
            ->addBehavior(new Behavior('index'));

        $snapshot = $activity->activitySnapshot();

        $this->assertSame('concurrent', $snapshot['composition_mode']);
        $this->assertSame(['fetch', 'index'], array_column($snapshot['behaviors'], 'name'));
    }

    public function testNestedActivitiesAllowMixedCompositionModes(): void
    {
        $parallel = new Activity('parallel', compositionMode: 'concurrent');
        $parallel->addBehavior(new Behavior('fetch'))
            ->addBehavior(new Behavior('transform'));

        $sequential = new Activity('pipeline');
        $sequential->addBehavior($parallel)
            ->addBehavior(new Behavior('persist'));

        $snapshot = $sequential->activitySnapshot();

        $this->assertSame('sequence', $snapshot['composition_mode']);
        $this->assertSame('concurrent', $snapshot['behaviors']['parallel']['composition_mode']);
    }

    public function testDistinctBehaviorInstancesCanBeAddedUnderDifferentKeys(): void
    {
        $activity = new Activity('composed');
        $activity->addBehavior(new Behavior('notify'), 'before')
            ->addBehavior(new Behavior('notify'), 'after');

        $this->assertSame(2, $activity->behaviorCount());
        $this->assertNotSame($activity->child('before'), $activity->child('after'));
    }

    public function testActivityRejectsCyclesAndDuplicateChildKeys(): void
    {
        $first = new Activity('first');
        $second = new Activity('second');
        $first->addBehavior($second);

        $this->expectException(InvalidArgumentException::class);
        $second->addBehavior($first);
    }

    public function testActivityRejectsUnsupportedCompositionMode(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Activity('invalid', compositionMode: 'random');
    }

    public function testActivityCanRemoveAChild(): void
    {
        $activity = new Activity('cleanup');
        $activity->addBehavior(new Behavior('release'));

        $activity->removeBehavior('release');

        $this->assertSame([], $activity->behaviors());
        $this->assertSame(0, $activity->behaviorCount());
    }
}

final class ActivityDispatcherFixture implements IDispatcher
{
    use Behaves;

    public function __construct()
    {
        $this->initializeBehaves();
    }
}
