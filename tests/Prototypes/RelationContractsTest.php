<?php

namespace BlueFission\\Tests\\Prototypes;

use BlueFission\\Prototypes\\Identity\\Handle;
use BlueFission\\Prototypes\\Link;
use BlueFission\\Prototypes\\Relation;
use BlueFission\\Semantics\\Relator;
use InvalidArgumentException;
use PHPUnit\\Framework\\TestCase;

final class RelationContractsTest extends TestCase
{
    public function testLinkIsAConcreteRelationBetweenOpaqueEndpoints(): void
    {
        $source = new Handle('asset:one', 'asset');
        $target = new Handle('asset:two', 'asset');

        $link = new Link($source, $target, 'references', Relator::TO, ['weight' => 0.75]);

        $this->assertInstanceOf(Relation::class, $link);
        $this->assertSame($source, $link->source());
        $this->assertSame($target, $link->target());
        $this->assertSame('references', $link->type());
        $this->assertSame(Relator::TO, $link->relator());
        $this->assertSame(['weight' => 0.75], $link->metadata());
        $this->assertSame([
            'source' => $source->jsonSerialize(),
            'target' => $target->jsonSerialize(),
            'type' => 'references',
            'relator' => Relator::TO,
            'metadata' => ['weight' => 0.75],
        ], $link->toArray());
    }

    public function testLinkCanCarryItsOwnHandleWithoutConflatingEndpointIdentity(): void
    {
        $handle = new Handle('link:one', 'link');

        $link = new Link('node:a', 'node:b', handle: $handle);

        $this->assertSame($handle, $link->handle());
        $this->assertSame('link:one', $link->toArray()['handle']['value']);
        $this->assertSame('node:a', $link->source());
        $this->assertSame('node:b', $link->target());
    }

    public function testLinkCanUseDomainSpecificRelatorTokens(): void
    {
        $link = new Link('a', 'b', 'custom', 'beside');

        $this->assertSame('beside', $link->relator());
    }

    public function testLinkRequiresBothEndpointsAndANonEmptyType(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new Link('', 'target');
    }

    public function testLinkSerializesAsItsCanonicalArray(): void
    {
        $link = new Link('a', 'b', 'depends_on', metadata: ['required' => true]);

        $this->assertSame($link->toArray(), $link->jsonSerialize());
        $this->assertSame($link->toArray(), json_decode(json_encode($link), true));
    }
}
