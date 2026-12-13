<?php

namespace BlueFission\Tests\Data;

use BlueFission\Data\Space;
use PHPUnit\Framework\TestCase;

final class SpaceTest extends TestCase
{
    public function testSpaceCombinesDomainContextMountAndConditions(): void
    {
        $space = new Space();
        $space->protoId('space.workspace')
            ->domainName('Workspace')
            ->rule('visibility', 'private')
            ->defaultValue('sort', 'recent')
            ->mount(['driver' => 'filesystem', 'root' => '/workspace'])
            ->mountOption('read_only', true)
            ->addCondition([
                'name' => 'authenticated',
                'path' => 'user.authenticated',
                'expected' => true,
                'operator' => 'equals',
            ]);

        $this->assertSame('Workspace', $space->domainName());
        $this->assertSame('private', $space->rule('visibility'));
        $this->assertSame('recent', $space->defaultValue('sort'));
        $this->assertSame('/workspace', $space->mount()['root']);
        $this->assertTrue($space->mount()['read_only']);
        $this->assertTrue($space->conditionsMet(['user' => ['authenticated' => true]]));
    }
}
