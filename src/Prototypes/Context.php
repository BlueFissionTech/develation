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
    protected array $_contextPolicies = [];
    protected string $_contextScope = '';

    public function contextData(?array $context = null): array|static
    {
        if ($context === null) return $this->_contextValues;
        $this->_contextValues = $context;
        $this->_contextPolicies = [];
        foreach ($context as $key => $_) {
            $this->_contextPolicies[(string) $key] = [
                'scope' => $this->contextScope(),
                'visibility' => 'closed',
                'direction' => 'both',
            ];
        }
        return $this;
    }

    public function contextValue(string $key, mixed ...$value): mixed
    {
        if ($value === []) return $this->_contextValues[$key] ?? null;
        $this->_contextValues[$key] = $value[0];
        $this->_contextPolicies[$key] ??= ['scope' => $this->contextScope(), 'visibility' => 'closed', 'direction' => 'both'];
        return $this;
    }

    /** Set or retrieve the descriptive scope identity for this context owner. */
    public function contextScope(?string $scope = null): string|static
    {
        if ($scope === null) return $this->_contextScope !== '' ? $this->_contextScope : static::class;
        if (trim($scope) === '') throw new InvalidArgumentException('A context scope must be non-empty.');
        $this->_contextScope = $scope;
        return $this;
    }

    /** Set or retrieve the scope identity attached to one field. */
    public function contextFieldScope(string $key, ?string $scope = null): string|static
    {
        if ($scope === null) {
            return $this->_contextPolicies[$key]['scope'] ?? $this->contextScope();
        }
        if (trim($scope) === '') {
            throw new InvalidArgumentException('A context field scope must be non-empty.');
        }
        $this->_contextPolicies[$key] ??= [
            'scope' => $this->contextScope(),
            'visibility' => 'closed',
            'direction' => 'both',
        ];
        $this->_contextPolicies[$key]['scope'] = $scope;
        return $this;
    }

    /**
     * Mark a field open for explicit propagation in one or both directions.
     * Closed is the default and fields never cross an owner boundary implicitly.
     */
    public function contextVisibility(string $key, ?string $visibility = null, string $direction = 'both'): string|static
    {
        if ($visibility === null) return $this->_contextPolicies[$key]['visibility'] ?? 'closed';
        if (!in_array($visibility, ['closed', 'open'], true)) {
            throw new InvalidArgumentException('Context visibility must be closed or open.');
        }
        if (!in_array($direction, ['up', 'down', 'both'], true)) {
            throw new InvalidArgumentException('Context propagation direction must be up, down, or both.');
        }
        $this->_contextPolicies[$key] = [
            'scope' => $this->_contextPolicies[$key]['scope'] ?? $this->contextScope(),
            'visibility' => $visibility,
            'direction' => $direction,
        ];
        return $this;
    }

    /** Export only open fields configured for the requested direction. */
    public function contextExport(string $direction = 'both'): array
    {
        if (!in_array($direction, ['up', 'down', 'both'], true)) {
            throw new InvalidArgumentException('Context propagation direction must be up, down, or both.');
        }
        $export = [];
        foreach ($this->_contextValues as $key => $value) {
            $policy = $this->_contextPolicies[$key] ?? [];
            if (($policy['visibility'] ?? 'closed') !== 'open') continue;
            $allowed = $policy['direction'] ?? 'both';
            if ($direction !== 'both' && $allowed !== 'both' && $allowed !== $direction) continue;
            $export[$key] = [
                'value' => $value,
                'scope' => $policy['scope'] ?? $this->_contextScope,
                'direction' => $allowed,
            ];
        }
        return $export;
    }

    /** Import an explicitly exported context boundary while retaining its policy. */
    public function contextImport(array $fields): static
    {
        foreach ($fields as $key => $field) {
            if (!is_array($field) || !array_key_exists('value', $field)) continue;
            $this->_contextValues[(string) $key] = $field['value'];
            $this->_contextPolicies[(string) $key] = [
                'scope' => (string) ($field['scope'] ?? 'external'),
                'visibility' => 'open',
                'direction' => (string) ($field['direction'] ?? 'both'),
            ];
        }
        return $this;
    }

    public function contextHas(string $key): bool
    {
        return array_key_exists($key, $this->_contextValues);
    }

    public function contextRemove(string $key): static
    {
        unset($this->_contextValues[$key], $this->_contextPolicies[$key]);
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
