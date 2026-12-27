<?php

namespace BlueFission\Prototypes;

/**
 * Moment anchors information to a temporal reference or interval.
 * It stores temporal coordinates without imposing a clock, calendar,
 * timezone policy, or event scheduler.
 */
trait Moment
{
    public function momentAt(mixed $at = null): mixed
    {
        $this->prototypeBoot('moment');
        $this->kind('moment');
        if (func_num_args() === 0) return $this->prototypeGet('moment_at');
        return $this->prototypeSet('moment_at', $this->prototypeSnapshotValue($at), 'prototypes.moment.at_set');
    }

    public function momentDuration(int|float|null $duration = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('moment_duration');
        return $this->prototypeSet('moment_duration', $duration, 'prototypes.moment.duration_set');
    }

    public function momentBasis(mixed $basis = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('moment_basis');
        return $this->prototypeSet('moment_basis', $this->prototypeSnapshotValue($basis), 'prototypes.moment.basis_set');
    }

    public function momentInterval(mixed $interval = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('moment_interval');
        return $this->prototypeSet('moment_interval', $this->prototypeSnapshotValue($interval), 'prototypes.moment.interval_set');
    }
}
