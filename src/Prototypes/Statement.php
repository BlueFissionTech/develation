<?php

namespace BlueFission\Prototypes;

/**
 * Minimal interoperable semantic statement.
 *
 * This is a data contract, not a grammar, parser, evaluator, or execution plan.
 * Values remain opaque so downstream semantic systems can retain their own
 * richer objects and vocabularies.
 */
final class Statement
{
    private const FIELDS = [
        'type', 'context', 'priority', 'subject', 'negation', 'modality',
        'behavior', 'condition', 'object', 'relationship', 'indirectObject',
        'position',
    ];

    private array $fields = [];

    public function __construct(array $fields = [])
    {
        foreach ($fields as $name => $value) {
            $this->field((string) $name, $value);
        }
    }

    public function field(string $name, mixed ...$value): mixed
    {
        if (!in_array($name, self::FIELDS, true)) {
            throw new \InvalidArgumentException("Unknown statement field: {$name}");
        }
        if ($value === []) {
            return $this->fields[$name] ?? null;
        }
        $this->fields[$name] = $value[0];
        return $this;
    }

    public function subject(mixed ...$value): mixed { return $this->field('subject', ...$value); }
    public function behavior(mixed ...$value): mixed { return $this->field('behavior', ...$value); }
    public function object(mixed ...$value): mixed { return $this->field('object', ...$value); }
    public function indirectObject(mixed ...$value): mixed { return $this->field('indirectObject', ...$value); }
    public function modality(mixed ...$value): mixed { return $this->field('modality', ...$value); }
    public function relationship(mixed ...$value): mixed { return $this->field('relationship', ...$value); }
    public function condition(mixed ...$value): mixed { return $this->field('condition', ...$value); }
    public function context(mixed ...$value): mixed { return $this->field('context', ...$value); }
    public function position(mixed ...$value): mixed { return $this->field('position', ...$value); }
    public function negation(mixed ...$value): mixed { return $this->field('negation', ...$value); }

    public function entities(): array
    {
        return array_values(array_filter([
            $this->subject(), $this->object(), $this->indirectObject(),
        ], static fn ($value) => $value !== null));
    }

    public function isComplete(): bool
    {
        return $this->subject() !== null
            && $this->behavior() !== null
            && $this->object() !== null;
    }

    public function toArray(): array
    {
        return $this->fields;
    }

    public function snapshot(): array
    {
        return $this->toArray();
    }
}
