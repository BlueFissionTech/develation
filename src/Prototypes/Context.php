<?php

namespace BlueFission\Prototypes;

use BlueFission\IVal;
use DateTimeInterface;
use BackedEnum;
use Stringable;
use InvalidArgumentException;

/**
 * Context
 *
 * A generic named value collection. Values are intentionally unconstrained:
 * consumers decide what they mean, how they are selected, and whether they
 * represent state, observations, references, or other contextual material.
 */
trait Context
{
    protected array $_contextValues = [];

    public function contextData(?array $context = null): array|static
    {
        if ($context === null) return $this->_contextValues;
        $this->_contextValues = $context;
        return $this;
    }

    public function contextValue(string $key, mixed ...$value): mixed
    {
        if ($value === []) return $this->_contextValues[$key] ?? null;
        $this->_contextValues[$key] = $value[0];
        return $this;
    }

    public function contextHas(string $key): bool
    {
        return array_key_exists($key, $this->_contextValues);
    }

    public function contextRemove(string $key): static
    {
        unset($this->_contextValues[$key]);
        return $this;
    }

    public function contextSnapshot(): array
    {
        return $this->contextSnapshotValue($this->_contextValues);
    }

    protected function contextSnapshotValue(mixed $value): mixed
    {
        if ($value instanceof IVal) {
            return $this->contextSnapshotValue($value->val());
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DATE_ATOM);
        }

        if ($value instanceof BackedEnum) {
            return $this->contextSnapshotValue($value->value);
        }

        if ($value instanceof \JsonSerializable) {
            return $this->contextSnapshotValue($value->jsonSerialize());
        }

        if (is_array($value)) {
            $snapshot = [];
            foreach ($value as $key => $item) {
                $snapshot[$key] = $this->contextSnapshotValue($item);
            }
            return $snapshot;
        }

        if (is_object($value)) {
            if (method_exists($value, 'snapshot')) {
                return $this->contextSnapshotValue($value->snapshot());
            }
            if (method_exists($value, 'toArray')) {
                return $this->contextSnapshotValue($value->toArray());
            }
            if ($value instanceof Stringable) {
                return (string) $value;
            }
            throw new InvalidArgumentException('Snapshots require objects to expose JsonSerializable, snapshot(), toArray(), or Stringable.');
        }

        if (is_resource($value)) {
            throw new InvalidArgumentException('Snapshots cannot contain resources.');
        }

        return $value;
    }
}
