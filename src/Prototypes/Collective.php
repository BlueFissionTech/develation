<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;
use BlueFission\Str;
use BlueFission\Val;

trait Collective
{
    use HasMembers;

    protected function collectiveMemberSnapshotField(): string
    {
        return 'collective_members';
    }

    public function collectiveKind(?string $kind = null): mixed
    {
        $this->prototypeBoot('collective');
        $this->kind('collective');
        if (Val::isNull($kind)) {
            return (string) $this->prototypeGet('collective_kind', 'collective');
        }
        return $this->prototypeSet('collective_kind', Str::trim($kind), 'prototypes.collective.kind_set');
    }

    public function collectiveRule(string $name, mixed $value = null): mixed
    {
        $rules = Arr::toArray($this->prototypeGet('collective_rules', []));
        if (func_num_args() === 1) {
            return $rules[$name] ?? null;
        }
        $rules[$name] = $this->prototypeSnapshotValue($value);
        return $this->prototypeSet('collective_rules', $rules, 'prototypes.collective.rule_changed');
    }

    public function collectiveRules(): array
    {
        return Arr::toArray($this->prototypeGet('collective_rules', []));
    }

    public function collectiveState(?string $name = null, mixed $value = null): mixed
    {
        $state = Arr::toArray($this->prototypeGet('collective_state', []));
        if (Val::isNull($name)) {
            return $state;
        }
        if (func_num_args() === 1) {
            return $state[$name] ?? null;
        }
        $state[$name] = $this->prototypeSnapshotValue($value);
        return $this->prototypeSet('collective_state', $state, 'prototypes.collective.state_changed');
    }

    public function sharedDestiny(mixed $destiny = null): mixed
    {
        if (Val::isNull($destiny)) {
            return $this->prototypeGet('collective_destiny');
        }
        return $this->prototypeSet('collective_destiny', $this->prototypeSnapshotValue($destiny), 'prototypes.collective.destiny_set');
    }
}
