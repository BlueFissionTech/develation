<?php

namespace BlueFission\\Prototypes;

/**
 * Minimal interoperable semantic statement.
 *
 * A Statement describes a claim, observation, expectation, or other
 * proposition about a subject. It is a data contract, not a grammar, parser,
 * evaluator, proof system, or execution plan. Values remain opaque so
 * downstream semantic systems can retain richer domain representations.
 */
class Statement implements \\JsonSerializable
{
    private array $fields = [];

    public function __construct(array $fields = [])
    {
        $this->assign($fields, true);
    }

    /**
     * Mass-assign statement fields from an array or JSON object string.
     *
     * Existing fields are retained unless $replace is true. Legacy field
     * aliases are normalized at the same boundary for constructor and updates.
     */
    public function assign(array|string $data, bool $replace = false): static
    {
        if (is_string($data)) {
            try {
                $decoded = json_decode($data, false, 512, JSON_THROW_ON_ERROR);
            } catch (\\JsonException $exception) {
                throw new \\InvalidArgumentException('Statement JSON must be valid JSON.', 0, $exception);
            }

            if (!$decoded instanceof \\stdClass) {
                throw new \\InvalidArgumentException('Statement JSON must contain an object.');
            }

            $data = get_object_vars($decoded);
        }

        $aliases = [
            'behavior' => 'predicate',
            'relationship' => 'relator',
            'negation' => 'negated',
        ];

        foreach ($aliases as $alias => $canonical) {
            if (array_key_exists($alias, $data)) {
                if (!array_key_exists($canonical, $data)) {
                    $data[$canonical] = $data[$alias];
                }
                unset($data[$alias]);
            }
        }

        if ($replace) {
            $this->fields = [];
        }

        foreach ($data as $name => $value) {
            $this->field((string) $name, $value);
        }

        return $this;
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
        if ($value === []) return (bool) ($this->field('negated') ?? false);
        return $this->field('negated', $value[0]);
    }

    public function behavior(mixed ...$value): mixed
    {
        return $value === [] ? $this->predicate() : $this->predicate($value[0]);
    }

    public function relationship(mixed ...$value): mixed
    {
        return $value === [] ? $this->relator() : $this->relator($value[0]);
    }

    public function negation(mixed ...$value): mixed
    {
        return $value === [] ? $this->negated() : $this->negated((bool) $value[0]);
    }

    public function entities(): array
    {
        return array_values(array_filter([
            $this->subject(), $this->object(), $this->indirectObject(),
        ], static fn ($value) => $value !== null));
    }

    public function isComplete(): bool
    {
        foreach (['subject', 'predicate'] as $field) {
            $value = $this->field($field);
            if ($value === null || $value === '' || $value === []) return false;
        }
        return true;
    }

    public function toArray(): array { return $this->fields; }
    public function snapshot(): array { return $this->toArray(); }
    public function jsonSerialize(): array { return $this->toArray(); }
}
