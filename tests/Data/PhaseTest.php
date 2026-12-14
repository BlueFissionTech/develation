<?php

namespace BlueFission\\Tests\\Data;

use BlueFission\\Data\\Activity;
use BlueFission\\Data\\Phase;
use InvalidArgumentException;
use PHPUnit\\Framework\\TestCase;

final class PhaseTest extends TestCase
{
    public function testPhaseIsAnActivityWithAnExplicitNonNegativePosition(): void
    {
        $phase = new Phase('execute', 2);

        $this->assertInstanceOf(Activity::class, $phase);
        $this->assertSame(2, $phase->position());
        $this->assertSame(2, $phase->activitySnapshot()['position']);
    }

    public function testPhaseRejectsNegativePositions(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Phase('invalid', -1);
    }

    public function testPhasePositionCanBeUpdated(): void
    {
        $phase = new Phase('prepare', 0);
        $phase->position(3);

        $this->assertSame(3, $phase->position());
    }

    public function testActivityStoresAndRetrievesOrderedPhases(): void
    {
        $activity = new Activity('publish');
        $complete = new Phase('complete', 30);
        $prepare = new Phase('prepare', 10);
        $execute = new Phase('execute', 20);

        $activity->addPhase($complete)
            ->addPhase($prepare)
            ->addPhase($execute);

        $this->assertSame(3, $activity->phaseCount());
        $this->assertSame($prepare, $activity->phase('prepare'));
        $this->assertSame(
            ['prepare', 'execute', 'complete'],
            array_map(
                static fn (Phase $phase): string => $phase->name(),
                array_values($activity->phases())
            )
        );
        $this->assertSame($execute, $activity->nextPhase($prepare));
        $this->assertSame($complete, $activity->nextPhase('execute'));
        $this->assertNull($activity->nextPhase($complete));
    }

    public function testPhaseCanContainBehaviorsWithoutExecutingThem(): void
    {
        $phase = new Phase('execute', 1);
        $phase->addBehavior(new \\BlueFission\\Behavioral\\Behaviors\\Behavior('transform'));

        $this->assertTrue($phase->hasBehavior('transform'));
        $this->assertSame('execute', $phase->activitySnapshot()['name']);
        $this->assertSame('transform', $phase->activitySnapshot()['behaviors']['transform']['name']);
    }

    public function testActivitySnapshotIncludesOrderedPhaseDefinitions(): void
    {
        $activity = new Activity('workflow');
        $activity->addPhase(new Phase('second', 20))
            ->addPhase(new Phase('first', 10));

        $snapshot = $activity->activitySnapshot();

        $this->assertSame(['first', 'second'], array_column($snapshot['phases'], 'name'));
        $this->assertSame([10, 20], array_column($snapshot['phases'], 'position'));
    }

    public function testActivityRejectsDuplicatePhaseKeysAndCanRemovePhases(): void
    {
        $activity = new Activity('workflow');
        $activity->addPhase(new Phase('prepare', 0));

        try {
            $activity->addPhase(new Phase('prepare', 1));
            $this->fail('Expected duplicate phase key to be rejected.');
        } catch (InvalidArgumentException $exception) {
            $this->assertStringContainsString('already exists', $exception->getMessage());
        }

        $activity->removePhase('prepare');
        $this->assertSame([], $activity->phases());
        $this->assertSame(0, $activity->phaseCount());
    }
}
