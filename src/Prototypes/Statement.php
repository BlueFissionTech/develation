<?php

namespace BlueFission\Prototypes;

/**
 * Minimal interoperable semantic statement.
 *
 * This is a data contract, not a grammar, parser, evaluator, or execution plan.
 * Values remain opaque so downstream semantic systems can retain richer types.
 *
 * Predicate and relator are distinct semantic slots. Negation qualifies the
 * statement and never needs to be encoded by inventing a compound predicate.
 */
class Statement
{
    private array $fields = [];

    public function __construct(array $fields = [])
    {
        // Normalize the earlier Automata field names at the boundary while
        // keeping the canonical serialized statement vocabulary explicit.
        $aliases = [
            'behavior' => 'predicate',
            'relationship' => 'relator',
            'negation' => 'negated',
        ];
        foreach ($aliases as $alias => $canonical) {
            if (array_key_exists($alias, $fields)) {
                if (!array_key_exists($canonical, $fields)) {
                    $fields[$canonical] = $fields[$alias];
                }
                unset($fields[$alias]);
            }
        }

        foreach ($fields as $name => $value) {
            $this->field((string) $name, $value);
        }
    }

    public function field(string $name, mixed ...$value): mixed
    {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('A statement field requires a name.');
        }
        if ($value === []) {
            return $this->fields[$name] ?? null;
        }
        $this->fields[$name] = $value[0];
        return $this;
    }

    public function subject(mixed ...$value): mixed { return $this->field('subject', ...$value); }
    public function predicate(mixed ...$value): mixed { return $this->field('predicate', ...$value); }
    public function relator(mixed ...$value): mixed { return $this->field('relator', ...$value); }
    public function object(mixed ...$value): mixed { return $this->field('object', ...$value); }
    public function indirectObject(mixed ...$value): mixed { return $this->field('indirect_object', ...$value); }
    public function modality(mixed ...$value): mixed { return $this->field('modality', ...$value); }
    public function condition(mixed ...$value): mixed { return $this->field('condition', ...$value); }
    public function context(mixed ...$value): mixed { return $this->field('context', ...$value); }
    public function position(mixed ...$value): mixed { return $this->field('position', ...$value); }
    public function negated(?bool ...$value): mixed
    {
        if ($value === []) {
            return (bool) ($this->field('negated') ?? false);
        }
        return $this->field('negated', $value[0]);
    }

    /**
     * Compatibility accessors for consumers using Automata's earlier field
     * vocabulary. Canonical serialization uses predicate, relator, negated.
     */
    public function behavior(mixed ...$value): mixed
    {
        return $value === []
            ? $this->predicate()
            : $this->predicate($value[0]);
    }

    public function relationship(mixed ...$value): mixed
    {
        return $value === []
            ? $this->relator()
            : $this->relator($value[0]);
    }

    public function negation(mixed ...$value): mixed
    {
        return $value === []
            ? $this->negated()
            : $this->negated((bool) $value[0]);
    }

    public function entities(): array
    {
        return array_values(array_filter([
            $this->subject(), $this->object(), $this->indirectObject(),
        ], static fn ($value) => $value !== null));
    }

    public function isComplete(): bool
    {
        foreach (['subject', 'predicate', 'object'] as $field) {
            $value = $this->field($field);
            if ($value === null || $value === '' || $value === []) {
                return false;
            }
        }
        return true;
    }

    public function toArray(): array { return $this->fields; }
    public function snapshot(): array { return $this->toArray(); }
}
