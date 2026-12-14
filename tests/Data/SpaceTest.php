<?php

namespace BlueFission\Tests\Data;

use BlueFission\Data\Data;
use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;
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

    public function testSpaceMountsAndTraversesIndependentIDataSources(): void
    {
        $filesystem = new SpaceMountFixture([
            'asset.one' => ['id' => 'asset.one', 'name' => 'One', 'type' => 'text/plain', 'payload' => 'first'],
        ]);
        $database = new SpaceMountFixture([
            'asset.two' => ['id' => 'asset.two', 'name' => 'Two', 'type' => 'application/json', 'payload' => ['value' => 2]],
        ]);
        $space = new Space();

        $space->mountSource('files', $filesystem, ['read_only' => true])
            ->mountSource('records', $database);

        $this->assertSame(['files', 'records'], array_keys($space->mountedSources()));
        // $this->assertSame(true, $space->options('files')['read_only']);
        $this->assertSame(true, $space->source('files')->mountOptions()['read_only']);
        $this->assertSame(['asset.one'], array_keys($space->traverse()['files']));
        $this->assertSame('first', $space->traverse()['files']['asset.one']['payload']);

        $assets = $space->traverseAssets();
        $this->assertCount(2, $assets);
        $this->assertSame('text/plain', $assets['asset.one']->assetType());
        $this->assertSame(['value' => 2], $assets['asset.two']->payload());

        $this->assertCount(2, $space->assets());
        $this->assertCount(2, $space->assetGraph()->nodes());

        $space->unmountSource('files');
        $this->assertNull($space->source('files'));
        $this->assertCount(1, $space->mountedSources());
    }
}

final class SpaceMountFixture extends Data implements IMountable
{
    use IsMountable;

    public function __construct(private array $items)
    {
        parent::__construct();
        $this->mountOptions(['read_only' => false]);
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $this->mountOptions($options);
        return $this->items;
    }
}
