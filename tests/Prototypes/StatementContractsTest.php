<?php

namespace BlueFission\\Tests\\Prototypes;

use BlueFission\\Prototypes\\Statement;
use BlueFission\\Semantics\\Modality;
use BlueFission\\Semantics\\Predicate;
use BlueFission\\Semantics\\Relator;
use PHPUnit\\Framework\\TestCase;

final class StatementContractsTest extends TestCase
{
    public function testNegatedExpectationUsesPredicateRelatorAndObject(): void
    {
        $statement = new Statement([
            'subject' => 'agent.1',
            'predicate' => Predicate::EXPECTS,
            'relator' => Relator::IN,
            'object' => 'list',
            'negated' => true,
        ]);

        $this->assertTrue($statement->isComplete());
        $this->assertSame(Predicate::EXPECTS, $statement->predicate());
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

    public function testCompatibilityAccessorsPreserveCanonicalStatementShape(): void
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

    public function testConstructionNormalizesEarlierAutomataFieldNames(): void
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

    public function testUnaryPhenomenaCanBeCompleteWithoutAnObjectTerm(): void
    {
        $statement = new Statement([
            'subject' => 'sensor.temperature',
            'predicate' => Predicate::OBSERVED,
            'modality' => Modality::ASSERTION,
            'context' => ['unit' => 'celsius', 'value' => 21.5],
        ]);

        $this->assertTrue($statement->isComplete());
        $this->assertSame(['sensor.temperature'], $statement->entities());
        $this->assertSame($statement->toArray(), $statement->jsonSerialize());
    }

    public function testMissingSubjectOrPredicateIsNotComplete(): void
    {
        $this->assertFalse((new Statement(['predicate' => 'observed']))->isComplete());
        $this->assertFalse((new Statement(['subject' => 'sensor']))->isComplete());
    }
}
