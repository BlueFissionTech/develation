<?php

namespace BlueFission\Tests\Data;

use BlueFission\Data\IMountable;
use BlueFission\Data\IsMountable;
use BlueFission\Data\Space;
use BlueFission\Data\Storage\Disk;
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

    public function testRegisteringAnInactiveDiskDoesNotTraverseUntilRequested(): void
    {
        $disk = new Disk([
            'location' => sys_get_temp_dir(),
            'name' => 'space-mount-inactive.tmp',
        ]);
        $space = new Space();

        $space->mountSource('disk', $disk);

        $this->assertSame([], $space->traverse()['disk']);
    }

    public function testSpaceMountsAndTraversesIndependentIDataSources(): void
    {
        $filesystem = new SpaceMountFixture([
            'asset.one' => [
                'id' => 'asset.one',
                'name' => 'One',
                'type' => 'text/plain',
                'payload' => 'first',
                'representation' => ['media_type' => 'text/plain', 'encoding' => 'utf-8'],
                'provenance' => ['origin' => 'fixture'],
            ],
        ]);
        $database = new SpaceMountFixture([
            'asset.two' => ['id' => 'asset.two', 'name' => 'Two', 'type' => 'application/json', 'payload' => ['value' => 2]],
        ]);
        $space = new Space();

        $space->mountSource('files', $filesystem, ['read_only' => true])
            ->mountSource('records', $database);

        $this->assertSame(['files', 'records'], array_keys($space->mountedSources()));
        $this->assertSame(0, $filesystem->mountCalls);
        $this->assertSame(['asset.one'], array_keys($space->traverse()['files']));
        $this->assertTrue($filesystem->lastOptions['read_only']);
        $this->assertSame('first', $space->traverse()['files']['asset.one']['payload']);

        $assets = $space->traverseAssets();
        $this->assertCount(2, $assets);
        $this->assertSame('text/plain', $assets['asset.one']->assetType());
        $this->assertSame(
            ['media_type' => 'text/plain', 'encoding' => 'utf-8'],
            $assets['asset.one']->representation()
        );
        $this->assertSame(['origin' => 'fixture'], $assets['asset.one']->provenance());
        $this->assertSame(['value' => 2], $assets['asset.two']->payload());

        $this->assertCount(2, $space->assets());
        $this->assertSame([], $space->collectiveGroups()->toArray());
        $this->assertCount(2, $space->assetGraph()->nodes());

        $space->unmountSource('files');
        $this->assertNull($space->source('files'));
        $this->assertCount(1, $space->mountedSources());
    }

    public function testSpaceAcceptsMountableSourcesWithoutIData(): void
    {
        $source = new SpaceMountFixture([
            'generated.one' => [
                'id' => 'generated.one',
                'name' => 'Generated',
                'type' => 'generated/value',
                'payload' => 42,
            ],
        ]);
        $space = new Space();

        $space->mountSource('generator', $source);

        $this->assertSame(['generator'], array_keys($space->mountedSources()));
        $this->assertSame(42, $space->traverse()['generator']['generated.one']['payload']);
    }

    public function testTraversalOptionsOverrideRegistrationAndProviderDefaults(): void
    {
        $source = new SpaceMountFixture([]);
        $source->mountOptions(['read_only' => false, 'format' => 'json']);
        $space = new Space();
        $space->mountSource('source', $source, [
            'read_only' => true,
            'registered' => true,
        ]);

        $space->traverse(null, [
            'read_only' => false,
            'requested' => true,
        ]);

        $this->assertSame([
            'read_only' => false,
            'format' => 'json',
            'registered' => true,
            'requested' => true,
        ], $source->lastOptions);
    }
}

final class SpaceMountFixture implements IMountable
{
    use IsMountable;

    public int $mountCalls = 0;
    public array $lastOptions = [];

    public function __construct(private array $items)
    {
        $this->mountOptions(['read_only' => false]);
    }

    protected function mountItems(?string $path, array $options): iterable
    {
        $this->mountCalls++;
        $this->lastOptions = $options;
        return $this->items;
    }
}
