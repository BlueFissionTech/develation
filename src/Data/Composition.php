<?php

namespace BlueFission\Data;

use BlueFission\Arr;
use BlueFission\Str;
use BlueFission\Prototypes\Proto;

/**
 * Composition
 *
 * A declarative registry describing how named information sources contribute
 * to a composite work. It does not fetch, transform, render, or execute them.
 */
class Composition extends Data
{
    use Proto;

    /**
     * @param mixed $config
     */
    public function __construct($config = null)
    {
        parent::__construct($config);
        $this->kind('composition');
    }

    /**
     * Add or replace a named source definition.
     *
     * @param string $name Stable name within this composition.
     * @param mixed $source Source reference or declarative source descriptor.
     * @param array<string, mixed> $options Role and source-specific options.
     * @return static
     */
    public function addSource(string $name, mixed $source, array $options = []): static
    {
        $name = trim($name);
        if ($name === '') {
            return $this;
        }

        $sources = Arr::toArray($this->prototypeGet('sources', []));
        $sources[$name] = [
            'name' => $name,
            'source' => $source,
            'role' => $options['role'] ?? 'content',
            'options' => $options,
            'enabled' => $options['enabled'] ?? true,
        ];

        return $this->prototypeSet('sources', $sources, 'data.composition.source_added');
    }

    /**
     * Return all source definitions, optionally filtered by role.
     *
     * @param string|null $role
     * @return array<string, array<string, mixed>>
     */
    public function sources(?string $role = null): array
    {
        $sources = Arr::toArray($this->prototypeGet('sources', []));

        if ($role === null) {
            return $sources;
        }

        return array_filter($sources, fn (array $source): bool => ($source['role'] ?? null) === $role);
    }

    /**
     * Retrieve one named source definition.
     *
     * @param string $name
     * @return array<string, mixed>|null
     */
    public function source(string $name): ?array
    {
        $sources = $this->sources();
        return $sources[$name] ?? null;
    }

    /**
     * Remove a named source definition.
     *
     * @param string $name
     * @return static
     */
    public function removeSource(string $name): static
    {
        $sources = $this->sources();
        unset($sources[$name]);

        return $this->prototypeSet('sources', $sources, 'data.composition.source_removed');
    }

    /**
     * Get or assign a composition archetype, such as feed, forum, or article.
     *
     * @param string|null $archetype
     * @return mixed
     */
    public function archetype(?string $archetype = null): mixed
    {
        if ($archetype === null) {
            return (string) $this->prototypeGet('archetype', 'generic');
        }

        return $this->prototypeSet('archetype', Str::trim($archetype), 'data.composition.archetype_set');
    }

    /**
     * Return the declarative composition definition.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => $this->protoId(),
            'name' => $this->name(),
            'archetype' => $this->archetype(),
            'sources' => $this->prototypeSnapshotValue($this->sources()),
            'meta' => $this->properties(),
        ];
    }
}
