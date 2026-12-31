<?php

namespace BlueFission\Prototypes;

/**
 * Portable semantic statement with a canonical grammatical field structure.
 *
 * Statements describe information; they do not imply transport or execution.
 * Object references are retained in memory and reduced to stable descriptive
 * references when serialized.
 */
class Statement implements \JsonSerializable
{
    public const DECLARATION = 'declaration';
    public const DIRECTIVE = 'directive';
    public const QUERY = 'query';

    private const TYPES = [self::DECLARATION, self::DIRECTIVE, self::QUERY];

    private array $fields = [];
    private $resolver = null;

    public function __construct(array $fields = [])
    {
        $this->assign($fields, true);
    }

    public static function types(): array
    {
        return self::TYPES;
    }

    public function assign(array|string $data, bool $replace = false): static
    {
        if (is_string($data)) {
            try {
                $decoded = json_decode($data, false, 512, JSON_THROW_ON_ERROR);
            } catch (\JsonException $exception) {
                throw new \InvalidArgumentException('Statement JSON must be valid JSON.', 0, $exception);
            }
            if (!$decoded instanceof \stdClass) {
                throw new \InvalidArgumentException('Statement JSON must contain an object.');
            }
            $data = $this->normalizeJsonValue(get_object_vars($decoded));
        }

        if ($replace) $this->fields = [];

        foreach ($data as $name => $value) {
            $this->field((string) $name, $value);
        }

        return $this;
    }

    private function normalizeJsonValue(mixed $value): mixed
    {
        if ($value instanceof \stdClass) {
            $value = get_object_vars($value);
        }
        if (is_array($value)) {
            $normalized = [];
            foreach ($value as $key => $item) {
                $normalized[$key] = $this->normalizeJsonValue($item);
            }
            return $normalized;
        }
        return $value;
    }

    public function field(string $name, mixed ...$value): mixed
    {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('A statement field requires a name.');
        }
        if ($value === []) return $this->fields[$name] ?? null;

        if ($name === 'type' && !in_array($value[0], self::TYPES, true)) {
            throw new \InvalidArgumentException('Statement type must be declaration, directive, or query.');
        }

        $this->fields[$name] = $value[0];
        return $this;
    }

    public function source(mixed ...$value): mixed { return $this->field('source', ...$value); }
    public function type(mixed ...$value): mixed { return $this->field('type', ...$value); }
    public function primary(mixed ...$value): mixed { return $this->field('primary', ...$value); }
    public function predicate(mixed ...$value): mixed { return $this->field('predicate', ...$value); }
    public function focus(mixed ...$value): mixed { return $this->field('focus', ...$value); }
    public function relator(mixed ...$value): mixed { return $this->field('relator', ...$value); }
    public function referent(mixed ...$value): mixed { return $this->field('referent', ...$value); }
    public function modality(mixed ...$value): mixed { return $this->field('modality', ...$value); }
    public function condition(mixed ...$value): mixed { return $this->field('condition', ...$value); }
    public function context(mixed ...$value): mixed { return $this->field('context', ...$value); }
    public function position(mixed ...$value): mixed { return $this->field('position', ...$value); }
    public function target(mixed ...$value): mixed { return $this->field('target', ...$value); }
    public function classification(mixed ...$value): mixed { return $this->field('classification', ...$value); }

    public function negated(?bool ...$value): mixed
    {
        if ($value === []) return (bool) ($this->field('negated') ?? false);
        return $this->field('negated', $value[0]);
    }

    public function entities(): array
    {
        return array_values(array_filter([
            $this->primary(), $this->focus(), $this->referent(), $this->target(),
        ], static fn ($value) => $value !== null));
    }

    public function isComplete(): bool
    {
        foreach (['type', 'primary', 'predicate'] as $field) {
            $value = $this->field($field);
            if ($value === null || $value === '' || $value === []) return false;
        }
        return true;
    }

    /** Attach an optional consumer-supplied resolver without making it data. */
    public function resolver(?callable $resolver = null): mixed
    {
        if (func_num_args() === 0) return $this->resolver;
        $this->resolver = $resolver;
        return $this;
    }

    /** Resolve descriptively through an explicitly supplied callback. */
    public function resolve(?callable $resolver = null, array $context = []): mixed
    {
        $resolver ??= $this->resolver;
        if ($resolver === null) return null;
        return $resolver($this, $context);
    }

    public function toArray(): array
    {
        $seen = [];
        return $this->serializeFields($seen);
    }

    private function serializeFields(array &$seen): array
    {
        $result = [];
        foreach ($this->fields as $name => $value) {
            $result[$name] = in_array($name, ['source', 'target'], true) && is_object($value)
                ? $this->serializeObjectReference($value, $seen)
                : $this->serializeValue($value, $seen);
        }
        return $result;
    }

    private function serializeObjectReference(object $value, array &$seen): array
    {
        $id = spl_object_id($value);
        $reference = ['@type' => get_class($value)];
        if (isset($seen[$id])) return $reference + ['@ref' => $id];
        $seen[$id] = true;

        // is_callable() treats objects with __call() as callable even when no
        // concrete handle() method exists. Calling that magic fallback can
        // recurse through dynamic property/behavior dispatch indefinitely.
        if (method_exists($value, 'handle') && is_callable([$value, 'handle'])) {
            try {
                $handle = $value->handle();
                if ($handle instanceof \JsonSerializable) {
                    $reference['@handle'] = $handle->jsonSerialize();
                    return $reference;
                }
                if ($handle instanceof \Stringable) {
                    $reference['@handle'] = (string) $handle;
                    return $reference;
                }
                if (is_scalar($handle) || $handle === null) {
                    $reference['@handle'] = $handle;
                    return $reference;
                }
            } catch (\Throwable) {
                // Fall through to the process-local identity.
            }
        }
        $reference['@object_id'] = $id;
        return $reference;
    }

    private function serializeValue(mixed $value, array &$seen): mixed
    {
        if (is_array($value)) {
            $result = [];
            foreach ($value as $key => $item) {
                $result[$key] = $this->serializeValue($item, $seen);
            }
            return $result;
        }

        if (is_object($value)) {
            $id = spl_object_id($value);
            if (isset($seen[$id])) {
                return ['@type' => get_class($value), '@ref' => $id];
            }
            $seen[$id] = true;

            if ($value instanceof self) return $value->serializeFields($seen);
            if ($value instanceof \DateTimeInterface) return $value->format(DATE_ATOM);
            if ($value instanceof \BackedEnum) return $this->serializeValue($value->value, $seen);
            if ($value instanceof \JsonSerializable) return $this->serializeValue($value->jsonSerialize(), $seen);
            if (method_exists($value, 'snapshot')) return $this->serializeValue($value->snapshot(), $seen);
            if (method_exists($value, 'toArray')) return $this->serializeValue($value->toArray(), $seen);
            if ($value instanceof \Stringable) return (string) $value;

            $reference = ['@type' => get_class($value)];
            $hasHandle = false;
            if (method_exists($value, 'handle') && is_callable([$value, 'handle'])) {
                try {
                    $handle = $value->handle();
                    if ($handle instanceof \JsonSerializable) {
                        $reference['@handle'] = $handle->jsonSerialize();
                        $hasHandle = true;
                    } elseif ($handle instanceof \Stringable) {
                        $reference['@handle'] = (string) $handle;
                        $hasHandle = true;
                    } elseif (is_scalar($handle) || $handle === null) {
                        $reference['@handle'] = $handle;
                        $hasHandle = true;
                    }
                } catch (\Throwable) {
                    // A descriptive reference remains available when handle lookup fails.
                }
            }
            if (!$hasHandle) $reference['@object_id'] = $id;
            return $reference;
        }

        if (is_resource($value)) {
            return ['@type' => 'resource', '@resource_type' => get_resource_type($value)];
        }
        return $value;
    }

    public function snapshot(): array { return $this->toArray(); }
    public function jsonSerialize(): array { return $this->toArray(); }
}
