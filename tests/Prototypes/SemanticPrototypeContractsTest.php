<?php

namespace BlueFission\\Tests\\Prototypes;

use BlueFission\\Obj;
use BlueFission\\Prototypes\\Flow;
use BlueFission\\Prototypes\\Load;
use BlueFission\\Prototypes\\Model;
use BlueFission\\Prototypes\\Moment;
use BlueFission\\Prototypes\\Proto;
use BlueFission\\Prototypes\\Risk;
use BlueFission\\Prototypes\\Shift;
use BlueFission\\Prototypes\\Signal;
use BlueFission\\Prototypes\\Strain;
use BlueFission\\Prototypes\\Trace;
use BlueFission\\Prototypes\\Value;
use BlueFission\\Semantics\\Classification;
use PHPUnit\\Framework\\TestCase;

final class SemanticPrototypeContractsTest extends TestCase
{
    public function testSemanticPrototypesRemainDescriptiveAndSnapshotFriendly(): void
    {
        $carrier = new SemanticPrototypeCarrier();
        $carrier->signalPayload(['temperature' => 22]);
        $carrier->signalSource('sensor.1');
        $carrier->signalStrength(0.8);
        $carrier->addTraceEntry(['event' => 'sampled']);
        $carrier->addTraceEntry(['event' => 'reported']);
        $carrier->shiftFrom('cold');
        $carrier->shiftTo('warm');
        $carrier->shiftDelta(['temperature' => 4]);
        $carrier->flowSource('sensor.1');
        $carrier->flowTarget('controller.1');
        $carrier->flowRate(2.5);
        $carrier->modelType('descriptive');
        $carrier->modelInputs(['temperature']);
        $carrier->modelOutputs(['state']);
        $carrier->assumptions(['calibrated sensor']);
        $carrier->limitations(['single sensor']);
        $carrier->momentAt('2026-12-27T00:00:00Z');
        $carrier->momentBasis('UTC');
        $carrier->valueAmount(22);
        $carrier->valueUnit('celsius');
        $carrier->valueUncertainty(0.2);
        $carrier->riskLikelihood('low');
        $carrier->riskImpact('moderate');
        $carrier->riskEvidence(['inspection.1']);
        $carrier->loadAmount(12);
        $carrier->loadCapacity(20);
        $carrier->strainMagnitude(0.6);
        $carrier->strainThreshold(0.9);

        $this->assertSame(['temperature' => 22], $carrier->signalPayload());
        $this->assertCount(2, $carrier->traceEntries());
        $this->assertSame('cold', $carrier->shiftFrom());
        $this->assertSame('warm', $carrier->shiftTo());
        $this->assertSame('controller.1', $carrier->flowTarget());
        $this->assertSame('descriptive', $carrier->modelType());
        $this->assertSame('UTC', $carrier->momentBasis());
        $this->assertSame('celsius', $carrier->valueUnit());
        $this->assertSame('low', $carrier->riskLikelihood());
        $this->assertSame(20, $carrier->loadCapacity());
        $this->assertSame(0.6, $carrier->strainMagnitude());
        $this->assertSame('strain', $carrier->snapshot()['kind']);
        $this->assertSame('void', Classification::VOID);
        $this->assertTrue(Classification::isKnown(Classification::VOID));
    }
}

final class SemanticPrototypeCarrier extends Obj
{
    use Proto;
    use Signal;
    use Trace;
    use Shift;
    use Flow;
    use Model;
    use Moment;
    use Value;
    use Risk;
    use Load;
    use Strain;
}
