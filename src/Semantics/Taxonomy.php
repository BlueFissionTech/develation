<?php

namespace BlueFission\Semantics;

use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\Prototypes\Proto;

/**
 * Prototype-backed registry of classification definitions.
 *
 * Taxonomy stores definitions and metadata; it does not assign
 * classifications to objects or impose a universal ontology. Consumers may
 * register canonical root tokens or domain-specific tokens of their own.
 */
final class Taxonomy extends Obj
{
    use Proto;

    public function __construct(Arr|array $data = [])
    {
        parent::__construct($data);
        $this->kind('taxonomy');
    }

    /**
     * Register or replace one classification definition.
     *
     * Definitions are opaque to the registry and may be any consumer-owned
     * representation, including null.
     */
    public function register(string $name, mixed $definition): static
    {
        $name = $this->normalizeName($name);
        if ($name === '') {
            throw new \\InvalidArgumentException('A taxonomy entry requires a non-empty name.');
        }
        $definitions = Arr::toArray($this->prototypeGet('taxonomy_definitions', []));
        $definitions[$name] = $definition;

        return $this->prototypeSet(
            'taxonomy_definitions',
            $definitions,
            'semantics.taxonomy.definition_registered'
        );
    }

    public function has(string $name): bool
    {
        $definitions = Arr::toArray($this->prototypeGet('taxonomy_definitions', []));
        $name = $this->normalizeName($name);
        return $name !== '' && array_key_exists($name, $definitions);
    }

    /**
     * Resolve a definition without interpreting its contents.
     *
     * array_key_exists() preserves the distinction between a registered null
     * definition and a missing name.
     */
    public function resolve(string $name, mixed $default = null): mixed
    {
        $definitions = Arr::toArray($this->prototypeGet('taxonomy_definitions', []));
        $name = $this->normalizeName($name);
        return $name !== '' && array_key_exists($name, $definitions) ? $definitions[$name] : $default;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        return Arr::toArray($this->prototypeGet('taxonomy_definitions', []));
    }

    public function remove(string $name): bool
    {
        $definitions = $this->all();
        $name = $this->normalizeName($name);
        if ($name === '' || !array_key_exists($name, $definitions)) {
            return false;
        }

        unset($definitions[$name]);
        $this->prototypeSet(
            'taxonomy_definitions',
            $definitions,
            'semantics.taxonomy.definition_removed'
        );
        return true;
    }

    private function normalizeName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('A taxonomy entry requires a non-empty name.');
        }
        return $name;
    }
}
