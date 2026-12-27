<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Obj;
use BlueFission\Prototypes\Flow;
use BlueFission\Prototypes\Load;
use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Model;
use BlueFission\Prototypes\Moment;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Risk;
use BlueFission\Prototypes\Shift;
use BlueFission\Prototypes\Signal;
use BlueFission\Prototypes\Strain;
use BlueFission\Prototypes\Trace;
use BlueFission\Prototypes\Value;
use BlueFission\Prototypes\Void;
use BlueFission\Prototypes\Identity\Authentication;
use BlueFission\Prototypes\Identity\Handle;
use BlueFission\Prototypes\Identity\Identifier;
use BlueFission\Prototypes\Identity\Identity;
use BlueFission\Prototypes\Identity\Recognition;
use BlueFission\Prototypes\Identity\Trust;
use PHPUnit\Framework\TestCase;

final class PhaseFiveSixContractsTest extends TestCase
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
        $carrier->isVoid(false);
        $carrier->voidReason('not applicable');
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
        $this->assertFalse($carrier->isVoid());
        $this->assertSame('descriptive', $carrier->modelType());
        $this->assertSame('UTC', $carrier->momentBasis());
        $this->assertSame('celsius', $carrier->valueUnit());
        $this->assertSame('low', $carrier->riskLikelihood());
        $this->assertSame(20, $carrier->loadCapacity());
        $this->assertSame(0.6, $carrier->strainMagnitude());
        $this->assertSame('strain', $carrier->snapshot()['kind']);
    }

    public function testIdentityRecognitionAuthenticationAndTrustAreDistinctRecords(): void
    {
        $identity = new Identity('subject.1', ['name' => 'Example'], ['source' => 'registry']);
        $recognition = new Recognition('subject.1', 0.82, ['match.1'], ['subject.2']);
        $authentication = new Authentication('subject.1', 'passkey', 'authenticated', ['assertion.1']);
        $trust = new Trust('subject.1', 'provisional', 0.64, ['limited_history'], ['record.1'], ['risk' => 'moderate']);

        $this->assertSame('subject.1', $identity->subject());
        $this->assertSame(0.82, $recognition->confidence());
        $this->assertTrue($authentication->isAuthenticated());
        $this->assertSame('provisional', $trust->level());
        $this->assertNotInstanceOf(Handle::class, new Identifier('record.1', 'registry', 'person'));
    }

    public function testMacroIsAnInspectableCompositionNotAnInterpreter(): void
    {
        $macro = new Macro(
            'provision-service',
            ['service'],
            ['environment'],
            ['validate', 'allocate'],
            ['permission:provision'],
            'provision service in environment',
            ['source' => 'fixture']
        );
        $macro->addOperation('configure');
        $macro->addRequirement('capability:network');

        $this->assertSame('provision-service', $macro->name());
        $this->assertSame(['validate', 'allocate', 'configure'], $macro->operations());
        $this->assertSame(['permission:provision', 'capability:network'], $macro->requirements());
        $this->assertSame('provision service in environment', $macro->expression());
        $this->assertSame('fixture', $macro->provenance()['source']);
        $this->assertSame($macro->toArray(), $macro->snapshot());
    }
}

final class SemanticPrototypeCarrier extends Obj
{
    use Proto;
    use Signal;
    use Trace;
    use Shift;
    use Flow;
    use Void;
    use Model;
    use Moment;
    use Value;
    use Risk;
    use Load;
    use Strain;
}
