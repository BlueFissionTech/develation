<?php

namespace BlueFission\Tests\Prototypes;

use BlueFission\Prototypes\Access\AccessContext;
use BlueFission\Prototypes\Access\AccessDecision;
use BlueFission\Prototypes\Contracts\AccessEvaluator;
use BlueFission\Prototypes\Identity\Authentication;
use BlueFission\Prototypes\Identity\Handle;
use BlueFission\Prototypes\Identity\Identifier;
use BlueFission\Prototypes\Identity\Identity;
use BlueFission\Prototypes\Identity\Recognition;
use BlueFission\Prototypes\Identity\Trust;
use PHPUnit\Framework\TestCase;

final class IdentityAndAccessContractsTest extends TestCase
{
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

    public function testRecognitionRejectsNonFiniteConfidence(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        new Recognition('subject.1', NAN);
    }

    public function testTrustRejectsNonFiniteConfidence(): void
    {
        $this->expectException(\\InvalidArgumentException::class);
        new Trust('subject.1', 'provisional', INF);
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
