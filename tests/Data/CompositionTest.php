<?php

namespace BlueFission\Tests\Data;

use BlueFission\Data\Composition;
use PHPUnit\Framework\TestCase;

final class CompositionTest extends TestCase
{
    public function testCompositionRegistersNamedSourcesByRole(): void
    {
        $composition = new Composition();
        $composition->protoId('composition.community')
            ->name('Community')
            ->archetype('forum')
            ->addSource('posts', ['provider' => 'database', 'table' => 'posts'], [
                'role' => 'content',
                'limit' => 20,
            ])
            ->addSource('navigation', 'category-index', ['role' => 'navigation'])
            ->addSource('activity', 'recent-comments', ['role' => 'activity']);

        $this->assertSame('forum', $composition->archetype());
        $this->assertCount(3, $composition->sources());
        $this->assertCount(1, $composition->sources('navigation'));
        $this->assertSame(20, $composition->source('posts')['options']['limit']);

        $composition->removeSource('activity');

        $this->assertCount(2, $composition->sources());
        $this->assertArrayNotHasKey('activity', $composition->definition()['sources']);
    }
}
