<?php

namespace BlueFission\Semantics;

/**
 * Registry of classification definitions. It does not classify objects or
 * impose a universal ontology; consumers own assignment and interpretation.
 */
final class Taxonomy
{
    /** @var array<string, mixed> */
    private array $definitions = [];

    public function register(string $name, mixed $definition): static
    {
        $name = trim($name);
        if ($name === '') {
            throw new \InvalidArgumentException('A taxonomy entry requires a non-empty name.');
        }
        $this->definitions[$name] = $definition;
        return $this;
    }

    public function has(string $name): bool
    {
        return array_key_exists($name, $this->definitions);
    }

    public function resolve(string $name, mixed $default = null): mixed
    {
        return $this->definitions[$name] ?? $default;
    }

    public function all(): array
    {
        return $this->definitions;
    }

    public function remove(string $name): bool
    {
        if (!$this->has($name)) {
            return false;
        }
        unset($this->definitions[$name]);
        return true;
    }
}
