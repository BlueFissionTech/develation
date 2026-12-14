<?php

namespace BlueFission\Tests\Data;

use BlueFission\Behavioral\Behaves;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Data\Activity;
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
}

final class ActivityDispatcherFixture implements IDispatcher
{
    use Behaves;
}
