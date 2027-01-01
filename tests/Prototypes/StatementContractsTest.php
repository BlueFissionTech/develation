<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Prototypes\Statement;
use BlueFission\Prototypes\Identity\Handle;
use BlueFission\Semantics\Classification;
use BlueFission\Semantics\Modality;
use BlueFission\Semantics\Predicate;
use BlueFission\Semantics\Relator;
use PHPUnit\Framework\TestCase;

final class StatementContractsTest extends TestCase
{
    public function testCanonicalGrammaticalFieldsAndStatementTypes(): void
    {
        $source = new \stdClass();
        $statement = new Statement([
            'source' => $source,
            'type' => Statement::DIRECTIVE,
            'primary' => Classification::SELF,
            'predicate' => Predicate::EXPECTS,
            'focus' => Classification::NODE,
            'relator' => Relator::THROUGH,
            'referent' => 'storage.adapter',
            'target' => 'service.consumer',
            'modality' => Modality::EXPECTATION,
            'negated' => true,
        ]);

        $this->assertSame([Statement::DECLARATION, Statement::DIRECTIVE, Statement::QUERY], Statement::types());
        $this->assertSame($source, $statement->source());
        $this->assertSame(Statement::DIRECTIVE, $statement->type());
        $this->assertSame(Classification::SELF, $statement->primary());
        $this->assertSame(Classification::NODE, $statement->focus());
        $this->assertSame('storage.adapter', $statement->referent());
        $this->assertSame('service.consumer', $statement->target());
        $this->assertTrue($statement->isComplete());
        $this->assertTrue($statement->negated());
        $this->assertArrayNotHasKey('subject', $statement->toArray());
        $this->assertArrayNotHasKey('object', $statement->toArray());
    }

    public function testNestedStatementsSerializeRecursively(): void
    {
        $inner = new Statement([
            'type' => Statement::DECLARATION,
            'primary' => Classification::SELF,
            'predicate' => Predicate::HAS,
            'focus' => Classification::HANDLE,
            'referent' => ['value' => 'storage:users/42'],
        ]);
        $outer = new Statement([
            'type' => Statement::DECLARATION,
            'primary' => Classification::TRACE,
            'predicate' => Predicate::CAPTURED,
            'focus' => Classification::EVENT,
            'referent' => ['evidence' => $inner],
        ]);

        $expected = $outer->toArray();
        $this->assertIsArray($expected['referent']['evidence']);
        $this->assertSame($inner->toArray(), $expected['referent']['evidence']);
        $this->assertSame($expected, json_decode(json_encode($outer, JSON_THROW_ON_ERROR), true));
    }

    public function testObjectReferencesSerializeAsDescriptors(): void
    {
        $source = new \stdClass();
        $target = new \stdClass();
        $statement = new Statement([
            'source' => $source,
            'target' => $target,
            'primary' => Classification::SELF,
            'predicate' => Predicate::IS,
        ]);

        $this->assertSame($source, $statement->source());
        $this->assertSame($target, $statement->target());
        $this->assertSame([
            '@type' => \stdClass::class,
            '@object_id' => spl_object_id($source),
        ], $statement->toArray()['source']);
        $this->assertSame([
            '@type' => \stdClass::class,
            '@object_id' => spl_object_id($target),
        ], $statement->toArray()['target']);
    }

    public function testObjectReferencesPreferStructuredHandles(): void
    {
        $source = new class {
            public function handle(): Handle
            {
                return new Handle('service:catalog', 'urn', 'services', 'service');
            }
        };
        $statement = new Statement(['source' => $source, 'primary' => Classification::SELF, 'predicate' => Predicate::IS]);

        $reference = $statement->toArray()['source'];
        $this->assertSame(get_class($source), $reference['@type']);
        $this->assertSame([
            'value' => 'service:catalog',
            'scheme' => 'urn',
            'namespace' => 'services',
            'type' => 'service',
        ], $reference['@handle']);
    }

    public function testOptionalResolverDoesNotBecomeStatementData(): void
    {
        $statement = new Statement(['type' => Statement::QUERY, 'primary' => Classification::SELF, 'predicate' => Predicate::EXPECTS]);
        $statement->resolver(static fn (Statement $statement, array $context) => $context['answer'] ?? null);

        $this->assertSame('resolved', $statement->resolve(null, ['answer' => 'resolved']));
        $this->assertArrayNotHasKey('resolver', $statement->toArray());
        $this->assertSame(Statement::QUERY, $statement->type());
    }

    public function testMassAssignmentAcceptsJsonObjectsAndCanReplace(): void
    {
        $statement = new Statement(['primary' => 'old']);
        $statement->assign('{"primary":"new","predicate":"observed","type":"declaration","referent":{"nested":{"value":3}}}', true);
        $this->assertSame([
            'primary' => 'new',
            'predicate' => 'observed',
            'type' => Statement::DECLARATION,
            'referent' => ['nested' => ['value' => 3]],
        ], $statement->toArray());
    }

    public function testEarlierGrammaticalNamesAreNotCompatibilityAliases(): void
    {
        $statement = new Statement([
            'subject' => 'legacy-subject',
            'object' => 'legacy-object',
            'indirect_object' => 'legacy-indirect',
            'behavior' => 'legacy-behavior',
            'relationship' => 'legacy-relationship',
            'negation' => true,
            'predicate' => Predicate::IS,
        ]);

        $this->assertNull($statement->primary());
        $this->assertNull($statement->focus());
        $this->assertNull($statement->referent());
        $this->assertSame('legacy-subject', $statement->field('subject'));
        $this->assertSame('legacy-object', $statement->field('object'));
        $this->assertSame('legacy-indirect', $statement->field('indirect_object'));
        $this->assertSame('legacy-behavior', $statement->field('behavior'));
        $this->assertSame('legacy-relationship', $statement->field('relationship'));
        $this->assertFalse($statement->negated());
        $this->assertFalse($statement->isComplete());
    }

    public function testRelationalSubstatementIsCompleteWithoutPredicateOrType(): void
    {
        $statement = new Statement([
            'primary' => Classification::SELF,
            'relator' => Relator::THROUGH,
            'referent' => 'storage.adapter',
        ]);

        $this->assertTrue($statement->isComplete());
        $this->assertNull($statement->type());
        $this->assertNull($statement->predicate());
    }

    public function testPredicateStatementDoesNotRequireType(): void
    {
        $statement = new Statement([
            'primary' => Classification::SELF,
            'predicate' => Predicate::IS,
        ]);

        $this->assertTrue($statement->isComplete());
        $this->assertNull($statement->type());
    }

    public function testInvalidStatementTypeIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Statement(['type' => 'message']);
    }

    public function testMassAssignmentRejectsNonObjectJson(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Statement())->assign('[1,2,3]');
    }

    public function testMassAssignmentRejectsInvalidJson(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Statement())->assign('{invalid');
    }
}
