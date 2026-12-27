<?php

namespace BlueFission\Prototypes;

/**
 * Void describes an explicitly absent, unavailable, or intentionally empty
 * scope. It is not interchangeable with null, false, zero, or an error.
 */
trait Void
{
    public function voidReason(mixed $reason = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('void_reason');
        return $this->prototypeSet('void_reason', $this->prototypeSnapshotValue($reason), 'prototypes.void.reason_set');
    }

    public function voidScope(mixed $scope = null): mixed
    {
        if (func_num_args() === 0) return $this->prototypeGet('void_scope');
        return $this->prototypeSet('void_scope', $this->prototypeSnapshotValue($scope), 'prototypes.void.scope_set');
    }

    public function isVoid(?bool $void = null): bool|static
    {
        $this->prototypeBoot('void');
        $this->kind('void');
        if ($void === null) return (bool) $this->prototypeGet('is_void', true);
        return $this->prototypeSet('is_void', $void, 'prototypes.void.status_set');
    }
}
