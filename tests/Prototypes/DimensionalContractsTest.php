<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Obj;
use BlueFission\Prototypes\Basis;
use BlueFission\Prototypes\Boundary;
use BlueFission\Prototypes\Continuum;
use BlueFission\Prototypes\Lattice;
use BlueFission\Prototypes\Path;
use BlueFission\Prototypes\Position;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Region;
use BlueFission\Prototypes\Transformation;
use BlueFission\Prototypes\Translation;
use BlueFission\Prototypes\Zone;
use PHPUnit\Framework\TestCase;

final class DimensionalContractsTest extends TestCase
{
    public function testPositionUsesAnExplicitBasisForCoordinateInterpretation(): void
    {
        $basis = new BasisContractCarrier();
        $basis->basisName('world');
        $basis->basisDimensions([
            'x' => ['unit' => 'm'],
            'y' => ['unit' => 'm'],
        ]);

        $position = new PositionContractCarrier();
        $position->basis($basis->snapshot());
        $position->coordinate('x', 3);
        $position->coordinate('y', 4);

        $this->assertSame('world', $basis->basisName());
        $this->assertSame(['x', 'y'], array_keys($basis->basisDimensions()));
        $this->assertSame($basis->snapshot(), $position->basis());
        $this->assertSame(5.0, $position->distanceTo(['x' => 6, 'y' => 8]));
    }

    public function testFrameAliasTracksCanonicalBasisWithoutStaleDuplicateState(): void
    {
        $position = new PositionContractCarrier();
        $position->frame('basis.legacy');
        $this->assertSame('basis.legacy', $position->basis());
        $this->assertSame('basis.legacy', $position->frame());

        $position->basis('basis.current');
        $this->assertSame('basis.current', $position->frame());
        $this->assertSame('basis.current', $position->snapshot()['basis']);
        $this->assertSame('basis.current', $position->snapshot()['frame']);
    }

    public function testTransformationAndTranslationRemainDistinct(): void
    {
        $carrier = new DimensionalStructureCarrier();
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
        $carrier = new DimensionalStructureCarrier();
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
        $carrier = new DimensionalStructureCarrier();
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

final class BasisContractCarrier extends Obj
{
    use Proto;
    use Basis;
}

final class PositionContractCarrier extends Obj
{
    use Proto;
    use Position;
}

final class DimensionalStructureCarrier extends Obj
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
