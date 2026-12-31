<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Obj;
use BlueFission\Prototypes\Contracts\MemberAware;
use BlueFission\Prototypes\HasMembers;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Domain;
use BlueFission\Prototypes\Collective;
use BlueFission\Prototypes\Identity\Handle;
use BlueFission\Prototypes\Statement;
use BlueFission\Prototypes\Resolution;
use BlueFission\Prototypes\ResolutionStatus;
use BlueFission\Semantics\Classification;
use BlueFission\Semantics\Modality;
use BlueFission\Semantics\Predicate;
use BlueFission\Semantics\Relator;
use BlueFission\Semantics\Taxonomy;
use PHPUnit\Framework\TestCase;

final class FoundationalContractsTest extends TestCase
{
    public function testMembershipDefaultsToLiveDirectMembersAndCanExpandCollectives(): void
    {
        $leaf = new BareMember('asset.1');
        $pack = new BareMemberGroup();
        $pack->addMember($leaf, 'leaf');
        $domain = new BareMemberGroup();
        $domain->addMember($pack, 'pack');

        $this->assertSame(['pack' => $pack], $domain->members());
        $this->assertSame([$leaf], $domain->members(true));
    }

    public function testMembershipCanPreserveOverlappingOccurrencesOrDeduplicate(): void
    {
        $member = new BareMember('asset.same');
        $group = new BareMemberGroup();
        $group->addMember($member, 'first');
        $group->addMember($member, 'second');

        $this->assertCount(1, $group->members());
        $this->assertCount(2, $group->members(false, false));
    }

    public function testMembershipUsesValueObjectHandlesForIdentity(): void
    {
        $first = new HandleMember(new Handle('asset:shared'));
        $second = new HandleMember(new Handle('asset:shared'));
        $group = new BareMemberGroup();
        $group->addMember($first, 'first');
        $group->addMember($second, 'second');

        $this->assertSame(['first' => $first], $group->members());
        $this->assertCount(2, $group->members(false, false));

        $qualified = new BareMemberGroup();
        $qualified->addMember(new HandleMember(new Handle('asset:shared', 'urn', 'inventory', 'asset')));
        $qualified->addMember(new HandleMember(new Handle('asset:shared', 'urn', 'archive', 'asset')));
        $this->assertCount(2, $qualified->members());

        $unqualified = new BareMemberGroup();
        $unqualified->addMember(new HandleMember(new Handle('asset:plain')));
        $unqualified->addMember(new StringHandleMember('asset:plain'));
        $this->assertCount(1, $unqualified->members());
    }

    public function testMembershipDoesNotRequireArbitraryArraysToBeSerializable(): void
    {
        $group = new BareMemberGroup();
        $group->addMember(['callback' => static fn () => null]);

        $this->assertCount(1, $group->members());
    }

    public function testRecursiveMembershipCanPreserveRepeatedCollectiveOccurrences(): void
    {
        $leaf = new BareMember('asset.shared');
        $pack = new BareMemberGroup();
        $pack->addMember($leaf, 'leaf');
        $domain = new BareMemberGroup();
        $domain->addMember($pack, 'first');
        $domain->addMember($pack, 'second');

        $this->assertCount(1, $domain->members(true, true));
        $this->assertCount(2, $domain->members(true, false));
    }

    public function testRecursiveMembershipPreservesDuplicatesInsideNestedContainers(): void
    {
        $leaf = new BareMember('asset.nested');
        $nested = new BareMemberGroup();
        $nested->addMember($leaf, 'first');
        $nested->addMember($leaf, 'second');
        $root = new BareMemberGroup();
        $root->addMember($nested, 'nested');

        $this->assertCount(1, $root->members(true, true));
        $this->assertCount(2, $root->members(true, false));
    }

    public function testRecursiveMembershipIsCycleSafe(): void
    {
        $left = new BareMemberGroup();
        $right = new BareMemberGroup();
        $leaf = new BareMember('asset.end');
        $left->addMember($right, 'right');
        $right->addMember($left, 'left');
        $right->addMember($leaf, 'leaf');

        $this->assertSame([$leaf], $left->members(true));
    }

    public function testDomainAndCollectiveShareOneMembershipImplementation(): void
    {
        $hybrid = new HybridDomainCollective();
        $member = new BareMember('asset.shared');
        $hybrid->addMember($member, 'shared');

        $this->assertSame(['shared' => $member], $hybrid->members());
        $snapshot = $hybrid->snapshot();
        $this->assertCount(1, $snapshot['domain_members']);
        $this->assertCount(1, $snapshot['collective_members']);
    }

    public function testStatementRetainsOpaqueSemanticValuesAndAutomataFieldNames(): void
    {
        $subject = new \stdClass();
        $statement = new Statement([
            'primary' => $subject,
            'predicate' => 'runs',
            'focus' => 'service',
            'referent' => 'database',
            'modality' => Modality::REQUIREMENT,
            'relator' => Relator::ON,
            'context' => ['scope' => 'runtime'],
        ]);

        $this->assertTrue($statement->isComplete());
        $this->assertSame($subject, $statement->primary());
        $this->assertSame('service', $statement->focus());
        $this->assertSame('database', $statement->referent());
        $this->assertSame('database', $statement->toArray()['referent']);
        $this->assertSame(Relator::ON, $statement->relator());
        $this->assertSame($subject, $statement->entities()[0]);
    }

    public function testSemanticVocabulariesHaveOperationalContracts(): void
    {
        $this->assertSame([
            Modality::ASSERTION,
            Modality::REQUIREMENT,
            Modality::PERMISSION,
            Modality::CAPABILITY,
            Modality::PROPENSITY,
            Modality::SPECIFICATION,
            Modality::EXPECTATION,
            Modality::IMPERATIVE,
            Modality::OPERATION,
        ], Modality::all());
        $this->assertTrue(Modality::isKnown(Modality::REQUIREMENT));
        $this->assertFalse(Modality::isKnown('asserted'));
        $this->assertSame([
            Predicate::IS,
            Predicate::HAS,
            Predicate::EXPECTS,
            Predicate::OBSERVED,
            Predicate::CAPTURED,
            Predicate::RESEMBLES,
            Predicate::SUPPORTS,
            Predicate::CONTRADICTS,
            Predicate::CAUSES,
            Predicate::AFFECTS,
            Predicate::RAISES,
        ], Predicate::all());
        $this->assertTrue(Predicate::isKnown(Predicate::SUPPORTS));
        $this->assertTrue(Predicate::isKnown(Predicate::EXPECTS));
        $this->assertFalse(Predicate::isKnown('greater_than'));
        $this->assertTrue(Relator::isAttachment(Relator::ON));
        $this->assertFalse(Relator::isContainment(Relator::ON));
    }

    public function testRootClassificationTokensHaveCanonicalOrder(): void
    {
        $this->assertSame([
            Classification::DOMAIN,
            Classification::NODE,
            Classification::PATH,
            Classification::HANDLE,
            Classification::BOUNDARY,
            Classification::ACCESS,
            Classification::EVENT,
            Classification::SIGNAL,
            Classification::STATE,
            Classification::TRACE,
            Classification::MOMENT,
            Classification::LINK,
            Classification::SHIFT,
            Classification::FLOW,
            Classification::VOID,
            Classification::MODEL,
            Classification::SELF,
            Classification::VALUE,
            Classification::RISK,
            Classification::LOAD,
            Classification::STRAIN,
            Classification::RESOLVE,
        ], Classification::all());
        $this->assertTrue(Classification::isKnown(Classification::DOMAIN));
        $this->assertFalse(Classification::isKnown('unknown'));
    }

    public function testTaxonomyRegistersDefinitionsAsPrototypeData(): void
    {
        $taxonomy = new Taxonomy();
        $definition = ['kind' => 'object', 'extends' => 'artifact'];
        $taxonomy->register(Classification::NODE, $definition);

        $this->assertSame('taxonomy', $taxonomy->kind());
        $this->assertTrue($taxonomy->has(Classification::NODE));
        $this->assertSame($definition, $taxonomy->resolve(Classification::NODE));
        $this->assertSame([Classification::NODE => $definition], $taxonomy->all());
        $this->assertSame(
            [Classification::NODE => $definition],
            $taxonomy->snapshot()['taxonomy_definitions']
        );

        $taxonomy->register(' nullable.definition ', null);
        $this->assertTrue($taxonomy->has(' nullable.definition '));
        $this->assertNull($taxonomy->resolve(' nullable.definition '));
        $this->assertTrue($taxonomy->remove(' nullable.definition '));
        $this->assertFalse($taxonomy->has('nullable.definition'));
        $this->assertFalse($taxonomy->has(' '));
        $this->assertSame('fallback', $taxonomy->resolve(' ', 'fallback'));
        $this->assertFalse($taxonomy->remove(' '));
    }

    public function testResolutionPreservesUncertaintyEvidenceAndProvenance(): void
    {
        $resolution = new Resolution(
            ResolutionStatus::AMBIGUOUS,
            null,
            ['candidate.a', 'candidate.b'],
            0.62,
            ['insufficient_discriminating_evidence'],
            ['multiple_candidates'],
            ['evidence.packet.1'],
            ['source' => 'fixture']
        );

        $this->assertFalse($resolution->isResolved());
        $this->assertCount(2, $resolution->alternatives());
        $this->assertSame(['evidence.packet.1'], $resolution->evidence());
        $this->assertSame('fixture', $resolution->provenance()['source']);
    }

    public function testResolutionCapturesPortableSnapshotsAtConstruction(): void
    {
        $source = new class {
            public array $values = ['state' => 'before'];
            public function snapshot(): array { return $this->values; }
        };

        $resolution = new Resolution(
            ResolutionStatus::RESOLVED,
            ['source' => $source],
            evidence: [$source]
        );

        $source->values['state'] = 'after';

        $this->assertSame('before', $resolution->value()['source']['state']);
        $this->assertSame('before', $resolution->evidence()[0]['state']);
        $this->assertSame('before', $resolution->snapshot()['value']['source']['state']);
    }

    public function testResolutionRejectsNonPortableObjectValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Resolution(value: new \stdClass());
    }

    public function testResolutionRejectsNonFiniteConfidence(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Resolution(confidence: NAN);
    }
}

final class BareMemberGroup implements MemberAware
{
    use HasMembers;
}

final class BareMember
{
    public function __construct(private string $id) {}
    public function id(): string { return $this->id; }
}

final class HandleMember
{
    public function __construct(private Handle $handle) {}
    public function handle(): Handle { return $this->handle; }
}

final class StringHandleMember
{
    public function __construct(private string $handle) {}
    public function handle(): string { return $this->handle; }
}

final class HybridDomainCollective extends Obj
{
    use Proto;
    use Domain;
    use Collective;
}
