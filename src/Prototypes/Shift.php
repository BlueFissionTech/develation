<?php

namespace BlueFission\Prototypes;

/**
 * Shift describes a change between two states or positions.
 * It records the transition; it does not calculate a universal transform.
 */
trait Shift
{
    public function shiftFrom(mixed $from = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('shift_from');
        return $this->prototypeSet('shift_from', $this->prototypeSnapshotValue($from), 'prototypes.shift.from_set');
    }

    public function shiftTo(mixed $to = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('shift_to');
        return $this->prototypeSet('shift_to', $this->prototypeSnapshotValue($to), 'prototypes.shift.to_set');
    }

    public function shiftDelta(mixed $delta = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('shift_delta');
        return $this->prototypeSet('shift_delta', $this->prototypeSnapshotValue($delta), 'prototypes.shift.delta_set');
    }

    public function shiftContext(mixed $context = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('shift_context');
        return $this->prototypeSet('shift_context', $this->prototypeSnapshotValue($context), 'prototypes.shift.context_set');
    }
}
