<?php

namespace BlueFission\Semantics;

use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\Prototypes\Proto;

/**
 * Prototype-backed registry of classification definitions.
 *
 * Taxonomy stores definitions and their metadata; it does not assign
 * classifications to objects or impose a universal ontology. Consumers may
 * register definitions against root tokens from Classification or against
 * domain-specific tokens of their own.
 *
 * The registry is itself a Proto object. Its identity, kind, metadata, and
 * taxonomy_definitions therefore participate in the ordinary prototype
 * snapshot model instead of living in an isolated private array.
 */
final class Taxonomy extends Obj
{
    use Proto;

    /**
     * Mark this carrier as a taxonomy prototype.
     *
     * @param Arr|array $data Optional initial prototype data.
     */
    public function __construct(Arr|array $data = [])
    {
        parent::__construct($data);
        $this->kind('taxonomy');
    }

    /**
     * Register or replace one classification definition.
     *
     * A definition is intentionally opaque to the registry. It may be a
     * scalar, array, object, or another prototype snapshot, depending on the
     * vocabulary being represented.
     *
     * @param string $name Stable token or classification name.
     * @param mixed  $definition Definition payload.
     */
    public function register(string $name, mixed $definition): static
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('A taxonomy entry requires a non-empty name.');
        }

        $definitions = Arr::toArray($this->prototypeGet('taxonomy_definitions', []));
        $definitions[$name] = $definition;

        return $this->prototypeSet(
            'taxonomy_definitions',
            $definitions,
            'semantics.taxonomy.definition_registered'
        );
    }

    /**
     * Determine whether a definition is registered under the given token.
     */
    public function has(string $name): bool
    {
        $definitions = Arr::toArray($this->prototypeGet('taxonomy_definitions', []));
        return array_key_exists($name, $definitions);
    }

    /**
     * Resolve a registered definition without interpreting its contents.
     *
     * array_key_exists() is used so an explicitly registered null definition
     * remains distinguishable from a missing entry.
     */
    public function resolve(string $name, mixed $default = null): mixed
    {
        $definitions = Arr::toArray($this->prototypeGet('taxonomy_definitions', []));
        return array_key_exists($name, $definitions) ? $definitions[$name] : $default;
    }

    /**
     * Return the registry's definitions in registration order.
     *
     * @return array<string, mixed>
     */
    public function all(): array
    {
        return Arr::toArray($this->prototypeGet('taxonomy_definitions', []));
    }

    /**
     * Remove a definition while preserving all other prototype data.
     */
    public function remove(string $name): bool
    {
        $definitions = $this->all();
        if (!array_key_exists($name, $definitions)) {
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
}
