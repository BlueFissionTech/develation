<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Prototypes\Pulse;
use PHPUnit\Framework\TestCase;

final class PulseTest extends TestCase
{
    public function testPulseIsAnImmediateSignalBearingBehavior(): void
    {
        $pulse = new Pulse('temperature.changed');

        $this->assertInstanceOf(Behavior::class, $pulse);
        $this->assertFalse($pulse->is_persistent());
        $this->assertSame(Pulse::SEQUENCE_MODE, $pulse->compositionMode());
    }

    public function testSignalPreservesHeterogeneousPayloadIdentity(): void
    {
        $payload = new \stdClass();
        $payload->color = 'blue';

        $pulse = new Pulse('object.color');
        $pulse->signalPayload($payload)
            ->source($payload)
            ->signalChannel('appearance')
            ->signalStrength(0.8);

        $this->assertSame($payload, $pulse->signalPayload());
        $this->assertSame($payload, $pulse->signalSource());
        $this->assertSame($payload, $pulse->source());
        $this->assertSame($payload, $pulse->pulseSnapshot()['signal']['payload']);
        $this->assertSame('appearance', $pulse->signalChannel());
        $this->assertSame(0.8, $pulse->signalStrength());
    }

    public function testPulseComposesRoutinesWithoutExecutingThem(): void
    {
        $pulse = new Pulse('system.changed');
        $pulse->addBehavior(new Behavior('refresh'));

        $this->assertSame(1, $pulse->behaviorCount());
        $this->assertSame('refresh', reset($pulse->pulseSnapshot()['behaviors'])['name']);
    }
}
