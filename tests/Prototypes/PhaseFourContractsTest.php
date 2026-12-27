<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Obj;
use BlueFission\Prototypes\Access\AccessContext;
use BlueFission\Prototypes\Access\AccessDecision;
use BlueFission\Prototypes\Basis;
use BlueFission\Prototypes\Contracts\AccessEvaluator;
use BlueFission\Prototypes\Identity\Handle;
use BlueFission\Prototypes\Position;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Statement;
use BlueFission\Semantics\Relator;
use PHPUnit\Framework\TestCase;

final class PhaseFourContractsTest extends TestCase
{
    public function testStatementRepresentsNegatedExpectationAsPredicateRelatorAndObject(): void
    {
        $statement = new Statement([
            'subject' => 'agent.1',
            'predicate' => \\BlueFission\\Semantics\\Predicate::EXPECTS,
            'relator' => Relator::IN,
            'object' => 'list',
            'negated' => true,
        ]);

        $this->assertTrue($statement->isComplete());
        $this->assertSame(\\BlueFission\\Semantics\\Predicate::EXPECTS, $statement->predicate());
        $this->assertSame(Relator::IN, $statement->relator());
        $this->assertTrue($statement->negated());
        $this->assertSame([
            'subject' => 'agent.1',
            'predicate' => 'expects',
            'relator' => Relator::IN,
            'object' => 'list',
            'negated' => true,
        ], $statement->toArray());
    }

    public function testStatementRetainsCompatibilityAccessorsWithoutChangingCanonicalShape(): void
    {
        $statement = new Statement([
            'subject' => 'agent.1',
            'predicate' => 'has',
            'object' => 'handle',
        ]);

        $this->assertSame('has', $statement->behavior());
        $statement->behavior('has');
        $this->assertSame('has', $statement->behavior());
        $this->assertSame('has', $statement->predicate());
        $statement->relationship(Relator::ON);
        $this->assertSame(Relator::ON, $statement->relator());
        $statement->negation(true);
        $this->assertTrue($statement->negated());
        $this->assertArrayNotHasKey('behavior', $statement->toArray());
        $this->assertArrayNotHasKey('relationship', $statement->toArray());
        $this->assertArrayNotHasKey('negation', $statement->toArray());
    }

    public function testStatementNormalizesEarlierAutomataFieldNamesAtConstruction(): void
    {
        $statement = new Statement([
            'subject' => 'agent.1',
            'behavior' => 'expects',
            'relationship' => Relator::IN,
            'object' => 'list',
            'negation' => true,
            'indirect_object' => 'catalog',
        ]);

        $this->assertSame('expects', $statement->predicate());
        $this->assertSame(Relator::IN, $statement->relator());
        $this->assertTrue($statement->negated());
        $this->assertSame('catalog', $statement->indirectObject());
        $this->assertArrayNotHasKey('behavior', $statement->toArray());
        $this->assertArrayNotHasKey('relationship', $statement->toArray());
        $this->assertArrayNotHasKey('negation', $statement->toArray());
    }

    public function testPositionUsesAnExplicitBasisForCoordinateInterpretation(): void
    {
        $basis = new BasisCarrier();
        $basis->basisName('world');
        $basis->basisDimensions([
            'x' => ['unit' => 'm'],
            'y' => ['unit' => 'm'],
        ]);

        $position = new PositionCarrier();
        $position->basis($basis->snapshot());
        $position->coordinate('x', 3);
        $position->coordinate('y', 4);

        $this->assertSame('world', $basis->basisName());
        $this->assertSame(['x', 'y'], array_keys($basis->basisDimensions()));
        $this->assertSame($basis->snapshot(), $position->basis());
        $this->assertSame(5.0, $position->distanceTo(['x' => 6, 'y' => 8]));
    }

    public function testHandleIsAnOpaqueAddressAndDoesNotAssertIdentity(): void
    {
        $handle = new Handle('asset:42', 'urn', 'inventory', 'asset');

        $this->assertSame('asset:42', $handle->value());
        $this->assertSame('asset:42', (string) $handle);
        $this->assertSame([
            'value' => 'asset:42',
            'scheme' => 'urn',
            'namespace' => 'inventory',
            'type' => 'asset',
        ], $handle->jsonSerialize());
    }

    public function testAccessContextAndDecisionRemainSeparateContracts(): void
    {
        $context = new AccessContext(
            actor: 'actor.1',
            operation: 'read',
            resource: 'resource.1',
            boundary: 'tenant.1',
            context: ['session' => 'session.1'],
            privileges: ['read'],
            trust: ['level' => 'provisional'],
            risk: ['score' => 0.2],
            evidence: ['evidence.1'],
            audit: ['request.1']
        );
        $decision = new AccessDecision(
            AccessDecision::CHALLENGE,
            ['insufficient_assurance'],
            ['require_mfa'],
            ['evidence.1'],
            ['request.1']
        );

        $this->assertSame('actor.1', $context->actor());
        $this->assertSame('read', $context->operation());
        $this->assertSame(AccessDecision::CHALLENGE, $decision->outcome());
        $this->assertFalse($decision->isAllowed());
        $this->assertSame(['require_mfa'], $decision->restrictions());
        $this->assertContains(AccessDecision::REDACT, AccessDecision::outcomes());
        $this->assertTrue((new class implements AccessEvaluator {
            public function evaluate(AccessContext $context): AccessDecision
            {
                return new AccessDecision(AccessDecision::DENY, ['fixture']);
            }
        })->evaluate($context)->outcome() === AccessDecision::DENY);
    }
}

final class BasisCarrier extends Obj
{
    use Proto;
    use Basis;
}

final class PositionCarrier extends Obj
{
    use Proto;
    use Position;
}
