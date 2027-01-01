<?php

namespace BlueFission\\Prototypes;

use BlueFission\\Semantics\\Attributes\\Predicate as PredicateTag;
use BlueFission\\Semantics\\Predicate;

/**
 * Minimal interoperable semantic statement.
 *
 * A Statement describes a claim, observation, expectation, or other
 * proposition about a subject. It is a data contract, not a grammar, parser,
 * evaluator, proof system, or execution plan. Values remain opaque so
 * downstream semantic systems can retain richer domain representations.
 *
 * Predicate names what is being said about the subject. Relator qualifies
 * the semantic relation between statement terms (for example, in, from, to,
 * or through); it does not define a structural Link or storage channel.
 * Modality qualifies the kind or force of the statement.
 */
class Statement implements \\JsonSerializable
{
    private array $fields = [];

    public function __construct(array $fields = [])
    {
        // Normalize earlier Automata field names at the boundary while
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
            throw new \\InvalidArgumentException('A statement field requires a name.');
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

    /**
     * A statement is structurally present when it identifies a subject and
     * predicate. Object terms are optional because many observed or asserted
     * phenomena are unary; domain-specific validation may impose more.
     */
    #[PredicateTag(Predicate::IS)]
    public function isComplete(): bool
    {
        foreach (['subject', 'predicate'] as $field) {
            $value = $this->field($field);
            if ($value === null || $value === '' || $value === []) {
                return false;
            }
        }
        return true;
    }

    public function toArray(): array { return $this->fields; }

    public function snapshot(): array { return $this->toArray(); }

    public function jsonSerialize(): array { return $this->toArray(); }
}
