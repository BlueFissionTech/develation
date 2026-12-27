<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Obj;
use BlueFission\Prototypes\Boundary;
use BlueFission\Prototypes\Continuum;
use BlueFission\Prototypes\Lattice;
use BlueFission\Prototypes\Path;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Region;
use BlueFission\Prototypes\Transformation;
use BlueFission\Prototypes\Translation;
use BlueFission\Prototypes\Zone;
use PHPUnit\Framework\TestCase;

final class PhaseFourStructuralTest extends TestCase
{
    public function testTransformationAndTranslationRemainDistinctContracts(): void
    {
        $carrier = new StructuralPrototypeCarrier();
        $carrier->transformationFrom('basis.local');
        $carrier->transformationTo('basis.world');
        $carrier->transformationMapping(['x' => 'longitude', 'y' => 'latitude']);
        $carrier->translationBasis('basis.world');
        $carrier->translationOrigin(['x' => 0, 'y' => 0]);
        $carrier->translationDelta(['x' => 4, 'y' => -2]);

        $this->assertSame('basis.local', $carrier->transformationFrom());
        $this->assertSame('basis.world', $carrier->transformationTo());
        $this->assertSame(['x' => 4, 'y' => -2], $carrier->translationDelta());
    }

    public function testContinuumAndRegionRetainExtentWithoutImposingMeasurement(): void
    {
        $carrier = new StructuralPrototypeCarrier();
        $carrier->continuumLower(0);
        $carrier->continuumUpper(100);
        $carrier->continuumUnit('percent');
        $carrier->continuumBounds(['lower_inclusive' => false, 'upper_inclusive' => true]);
        $carrier->regionBasis('screen');
        $carrier->regionExtent(['x' => [10, 90], 'y' => [20, 80]]);
        $carrier->regionConstraints(['clipped' => true]);

        $this->assertSame(0, $carrier->continuumLower());
        $this->assertSame(100, $carrier->continuumUpper());
        $this->assertSame('percent', $carrier->continuumUnit());
        $this->assertFalse($carrier->continuumBounds()['lower_inclusive']);
        $this->assertSame('screen', $carrier->regionBasis());
    }

    public function testLatticeZonePathAndBoundaryRemainOptionalStructures(): void
    {
        $carrier = new StructuralPrototypeCarrier();
        $carrier->latticeElements(['a', 'b', 'c']);
        $carrier->latticeRelations([['from' => 'a', 'to' => 'b', 'type' => 'adjacent']]);
        $carrier->zoneName('restricted');
        $carrier->zoneRegion('region.1');
        $carrier->pathOrigin('node.a');
        $carrier->addPathSegment('edge.ab');
        $carrier->pathDestination('node.b');
        $carrier->boundaryInside('tenant.a');
        $carrier->boundaryOutside('public');
        $carrier->boundaryPermeability(['read' => true, 'write' => false]);
        $carrier->boundaryRules(['requires' => 'membership']);

        $this->assertSame(['a', 'b', 'c'], $carrier->latticeElements());
        $this->assertSame('restricted', $carrier->zoneName());
        $this->assertSame(['edge.ab'], $carrier->pathSegments());
        $this->assertSame('tenant.a', $carrier->boundaryInside());
        $this->assertSame(['read' => true, 'write' => false], $carrier->boundaryPermeability());
    }
}

final class StructuralPrototypeCarrier extends Obj
{
    use Proto;
    use Transformation;
    use Translation;
    use Continuum;
    use Lattice;
    use Region;
    use Zone;
    use Path;
    use Boundary;
}
