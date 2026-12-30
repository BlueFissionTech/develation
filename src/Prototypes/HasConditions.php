<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;
use BlueFission\Str;
use BlueFission\DevElation as Dev;
use BlueFission\Prototypes\Contracts\Conditional;

/**
 * HasConditions
 *
 * Provides normalized condition registration and lightweight evaluation
 * against runtime context, state, and object properties. This is intentionally
 * generic so downstream systems can layer richer reasoning on top. Condition
 * confidence is metadata; conditionsMet() reports predicate satisfaction and
 * does not interpret confidence as a probability or resolution.
 */
trait HasConditions
{
    /**
     * Add one condition record, shorthand string, or resolver callback.
     *
     * @param mixed $condition
     * @param array<string, mixed> $meta
     * @return static
     */
    public function addCondition(mixed $condition, array $meta = []): static
    {
        $conditions = Arr::toArray($this->prototypeGet('conditions', []));
        $conditions[] = $this->normalizeConditionRecord($condition, $meta);

        return $this->prototypeSet('conditions', $conditions, 'prototypes.conditions.added');
    }

    /**
     * Return all normalized condition records.
     *
     * @return array<int, array<string, mixed>>
     */
    public function conditions(): array
    {
        return Arr::toArray($this->prototypeGet('conditions', []));
    }

    /**
     * Determine whether a named condition is registered.
     *
     * @param string $name
     * @return bool
     */
    public function hasCondition(string $name): bool
    {
        $name = Str::trim($name);
        foreach ($this->conditions() as $condition) {
            if (($condition['name'] ?? '') === $name) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether every registered condition is satisfied.
     *
     * @param array<string, mixed> $context
     * @return bool
     */
    public function conditionsMet(array $context = []): bool
    {
        foreach ($this->conditions() as $condition) {
            if (!$this->prototypeEvaluateConditionRecord($condition, $context)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Return only the conditions that are not satisfied by the current context.
     *
     * @param array<string, mixed> $context
     * @return array<int, array<string, mixed>>
     */
    public function unmetConditions(array $context = []): array
    {
        $unmet = [];

        foreach ($this->conditions() as $condition) {
            if (!$this->prototypeEvaluateConditionRecord($condition, $context)) {
                $unmet[] = $condition;
            }
        }

        return $unmet;
    }

    /**
     * Normalize shorthand conditions into a common record structure.
     *
     * @param mixed $condition
     * @param array<string, mixed> $meta
     * @return array<string, mixed>
     */
    protected function normalizeConditionRecord(mixed $condition, array $meta = []): array
    {
        if (is_callable($condition)) {
            return $this->validateConditionRecord($this->prototypeMergeArrays([
                'name' => 'condition_' . uniqid(),
                'resolver' => $condition,
                'operator' => 'resolver',
                'confidence' => 0.0,
            ], $meta));
        }

        if (is_array($condition)) {
            return $this->validateConditionRecord($this->prototypeMergeArrays([
                'name' => (string) ($condition['name'] ?? 'condition_' . uniqid()),
                'path' => $condition['path'] ?? $condition['property'] ?? null,
                'expected' => array_key_exists('expected', $condition)
                    ? $condition['expected']
                    : (array_key_exists('value', $condition) ? $condition['value'] : true),
                'operator' => $condition['operator'] ?? 'requires',
                'confidence' => (float) ($condition['confidence'] ?? 0.0),
            ], $condition, $meta));
        }

        return $this->validateConditionRecord($this->prototypeMergeArrays([
            'name' => (string) $condition,
            'path' => (string) $condition,
            'expected' => true,
            'operator' => 'requires',
            'confidence' => 0.0,
        ], $meta));
    }

    /**
     * Validate normalized confidence metadata without treating it as predicate truth.
     */
    protected function validateConditionRecord(array $condition): array
    {
        $confidence = $condition['confidence'] ?? 0.0;
        if (!is_numeric($confidence) || !is_finite((float) $confidence)
            || (float) $confidence < 0.0 || (float) $confidence > 1.0) {
            throw new \InvalidArgumentException('Condition confidence must be finite and between 0 and 1.');
        }
        $condition['confidence'] = (float) $confidence;
        return $condition;
    }

    /**
     * Evaluate one normalized condition record against runtime context.
     *
     * @param array<string, mixed> $condition
     * @param array<string, mixed> $context
     * @return bool
     */
    protected function prototypeEvaluateConditionRecord(array $condition, array $context = []): bool
    {
        $condition = Dev::apply('prototypes.conditions.evaluate.in', $condition);

        if (isset($condition['resolver']) && is_callable($condition['resolver'])) {
            return (bool) call_user_func($condition['resolver'], $context, $this, $condition);
        }

        $path = $condition['path'] ?? null;
        $expected = array_key_exists('expected', $condition)
            ? $condition['expected']
            : (array_key_exists('value', $condition) ? $condition['value'] : true);
        $operator = (string) ($condition['operator'] ?? 'requires');

        if (is_string($path) && $path !== '') {
            $actual = null;
            $found = $this->prototypeResolvePath($context, $path, $actual);

            if (!$found) {
                $properties = $this->prototypeGet('properties', []);
                $found = is_array($properties)
                    && $this->prototypeResolvePath($properties, $path, $actual);
            }

            if (!$found) {
                $state = $this->prototypeGet('state', []);
                $found = is_array($state)
                    && $this->prototypeResolvePath($state, $path, $actual);
            }

            return $this->prototypeCompare($actual, $expected, $operator);
        }

        return $this->prototypeCompare(true, $expected, $operator);
    }
}
