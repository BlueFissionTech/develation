<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;
use BlueFission\Val;

/**
 * Position describes a location in a named or implicit reference basis.
 *
 * Coordinates may be spatial, temporal, sequential, graph-relative,
 * conceptual, or interface-relative. The trait does not impose units or a
 * universal coordinate system; those belong to the associated Basis.
 */
trait Position
{
    /** Define metadata for one named position dimension. */
    public function defineDimension(string $name, array $descriptor = []): static
    {
        $dimensions = Arr::toArray($this->prototypeGet('dimensions', []));
        $dimensions[$name] = $this->prototypeMergeArrays([
            'label' => $name,
            'kind' => 'relative',
            'absolute' => false,
            'unit' => null,
            'default' => null,
            'comparable' => true,
            'directionality' => 'bidirectional',
        ], $descriptor);

        return $this->prototypeSet('dimensions', $dimensions, 'prototypes.position.dimension_defined');
    }

    public function dimensions(): array
    {
        return Arr::toArray($this->prototypeGet('dimensions', []));
    }

    public function coordinate(string $dimension, mixed $value = null): mixed
    {
        $coordinates = Arr::toArray($this->prototypeGet('coordinates', []));
        if (func_num_args() === 1) {
            return $coordinates[$dimension] ?? null;
        }
        $coordinates[$dimension] = $this->prototypeSnapshotValue($value);
        return $this->prototypeSet('coordinates', $coordinates, 'prototypes.position.coordinate_changed');
    }

    public function coordinates(): array
    {
        return Arr::toArray($this->prototypeGet('coordinates', []));
    }

    /** Get or assign the reference Basis for these coordinates. */
    public function basis(mixed $basis = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->prototypeGet('basis', $this->prototypeGet('frame'));
        }
        $value = $this->prototypeSnapshotValue($basis);
        $this->prototypeSet('basis', $value, 'prototypes.position.basis_set');
        // Keep the former frame field as a synchronized snapshot projection.
        $this->prototypeSet('frame', $value, 'prototypes.position.frame_set');
        return $this;
    }

    /** Frame remains a descriptive alias for consumers with frame terminology. */
    public function frame(mixed $frame = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->basis();
        }
        return $this->basis($frame);
    }

    public function anchor(mixed $anchor = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->prototypeGet('anchor');
        }
        return $this->prototypeSet('anchor', $this->prototypeSnapshotValue($anchor), 'prototypes.position.anchor_set');
    }

    public function translate(array $delta): static
    {
        $coordinates = $this->coordinates();
        foreach ($delta as $dimension => $amount) {
            $current = $coordinates[$dimension] ?? 0;
            $coordinates[$dimension] = is_numeric($current) && is_numeric($amount)
                ? $current + $amount
                : $amount;
        }
        $this->prototypeSet('coordinates', $coordinates, 'prototypes.position.translated');
        $this->position($coordinates);
        return $this;
    }

    public function distanceTo(mixed $other, ?array $dimensions = null): float|array|null
    {
        $otherCoordinates = [];
        if (is_object($other) && method_exists($other, 'coordinates')) {
            $otherCoordinates = $other->coordinates();
        } elseif (is_array($other)) {
            $otherCoordinates = $other;
        } else {
            return null;
        }

        if (is_object($other) && method_exists($other, 'basis')) {
            $otherBasis = $other->basis();
            if ($this->basis() !== null && $otherBasis !== null && $this->basis() !== $otherBasis) {
                return null;
            }
        }

        $dimensions = $dimensions ?? array_keys($this->prototypeMergeArrays($this->coordinates(), $otherCoordinates));
        $squared = 0.0;
        $deltas = [];
        $numeric = true;

        foreach ($dimensions as $dimension) {
            $left = $this->coordinate($dimension);
            $right = $otherCoordinates[$dimension] ?? null;
            if (is_numeric($left) && is_numeric($right)) {
                $diff = (float) $right - (float) $left;
                $deltas[$dimension] = $diff;
                $squared += $diff * $diff;
            } else {
                $numeric = false;
                $deltas[$dimension] = ['from' => $left, 'to' => $right];
            }
        }
        return $numeric ? sqrt($squared) : $deltas;
    }
}
