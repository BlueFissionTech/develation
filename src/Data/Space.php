<?php

namespace BlueFission\Data;

use BlueFission\Arr;
use BlueFission\Str;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Domain;
use BlueFission\Prototypes\HasConditions;
use BlueFission\Data\Graph\Graph;
use BlueFission\Data\Graph\Node;
use BlueFission\Collections\Group;
use InvalidArgumentException;

/**
 * Space
 *
 * A contextual domain in which assets, sources, and other spaces can be
 * organized. Mount descriptors remain declarative; mounted sources expose
 * their own contents through IMountable.
 */
class Space extends Data
{
    use Proto;
    use Domain;
    use HasConditions;

    /** @var array<string, array{source: IMountable, options: array}> */
    protected array $_mountedSources = [];

    public function mount(?array $mount = null): mixed
    {
        if ($mount === null) {
            return Arr::toArray($this->prototypeGet('mount', []));
        }

        return $this->prototypeSet('mount', $mount, 'data.space.mount_set');
    }

    public function mountOption(string $name, mixed $value): static
    {
        $mount = $this->mount();
        $mount[$name] = $value;

        return $this->mount($mount);
    }

    public function mountSource(string $name, IMountable $source, array $options = []): static
    {
        $name = Str::trim($name);
        if ($name === '') {
            throw new InvalidArgumentException('A mounted source requires a non-empty name.');
        }

        if (!$source->isMountable()) {
            throw new InvalidArgumentException(sprintf('%s does not permit mounting.', get_class($source)));
        }

        $this->_mountedSources[$name] = ['source' => $source, 'options' => $options];

        return $this;
    }

    public function unmountSource(string $name): static
    {
        unset($this->_mountedSources[$name]);

        return $this;
    }

    /** @return array<string, IMountable> */
    public function mountedSources(): array
    {
        $sources = [];
        foreach ($this->_mountedSources as $name => $mount) {
            $sources[$name] = $mount['source'];
        }

        return $sources;
    }

    public function source(string $name): ?IMountable
    {
        return $this->_mountedSources[$name]['source'] ?? null;
    }

    /**
     * Traverse mounted providers without assuming their physical storage model.
     *
     * @return array<string, array>
     */
    public function traverse(?string $path = null, array $options = []): array
    {
        $contents = [];

        foreach ($this->_mountedSources as $name => $mount) {
            $source = $mount['source'];
            $sourceOptions = Arr::replace($source->mountOptions(), $mount['options'], $options);
            $items = $source->mountContents($path, $sourceOptions);
            $contents[$name] = Arr::is($items) ? $items : iterator_to_array($items);
        }

        return $contents;
    }

    /**
     * Convert traversed records into Assets and retain them through Collective.
     *
     * @return array<string, Asset>
     */
    public function traverseAssets(?string $path = null, array $options = []): array
    {
        $assets = [];

        foreach ($this->traverse($path, $options) as $sourceName => $items) {
            foreach ($items as $key => $item) {
                if ($item instanceof Asset) {
                    $asset = $item;
                } else {
                    $record = Arr::is($item) ? $item : [];
                    $identity = (string) ($record['id'] ?? $sourceName . '.' . $key);

                    $asset = new Asset();
                    $asset->protoId($identity);
                    $asset->name((string) ($record['name'] ?? $key));
                    $asset->assetType((string) ($record['type'] ?? 'generic'));
                    $asset->payload(Arr::getPath($record, 'payload', $item));
                    $asset->property('source', $sourceName);
                    $asset->property('source_key', $key);

                    if (Arr::hasKey($record, 'path')) {
                        $asset->property('path', $record['path']);
                    } elseif ($path !== null) {
                        $asset->property('path', $path);
                    }

                    if (Arr::hasKey($record, 'parent')) {
                        $asset->property('parent', $record['parent']);
                    }

                    if (isset($record['representation']) && is_array($record['representation'])) {
                        $asset->representation($record['representation']);
                    }

                    if (isset($record['provenance']) && is_array($record['provenance'])) {
                        $asset->provenance($record['provenance']);
                    }
                }

                $memberKey = $asset->protoId() ?: $sourceName . '.' . $key;
                $this->addMember($asset, $memberKey);
                $assets[$memberKey] = $asset;
            }
        }

        return $assets;
    }

    /** @return Group<string, Asset> */
    public function assets(): Group
    {
        return $this->membersRegistry();
    }

    /** @return Group<string, mixed> */
    public function collectiveGroups(): Group
    {
        return $this->collectivesRegistry();
    }

    /**
     * Build a graph view of the currently accumulated Assets.
     * Parent links are interpreted only when the referenced Asset is present.
     */
    public function assetGraph(): Graph
    {
        $graph = new Graph();
        $assets = $this->assets();

        foreach ($assets as $id => $asset) {
            $graph->addNode(new Node((string) $id, $asset, [], [
                'kind' => 'asset',
                'asset_type' => $asset->assetType(),
            ]));
        }

        foreach ($assets as $id => $asset) {
            $parent = $asset->property('parent');
            if ($parent !== null && isset($assets[(string) $parent])) {
                $graph->connect((string) $parent, (string) $id, ['type' => 'contains']);
            }
        }

        return $graph;
    }

    public function spaceSnapshot(): array
    {
        $snapshot = $this->snapshot();
        $snapshot['mount'] = $this->mount();
        $snapshot['context'] = $this->context();
        $snapshot['conditions'] = $this->conditions();
        $snapshot['sources'] = [];

        foreach ($this->_mountedSources as $name => $mount) {
            $snapshot['sources'][$name] = [
                'class' => get_class($mount['source']),
                'options' => $mount['options'],
            ];
        }

        return $snapshot;
    }
}
