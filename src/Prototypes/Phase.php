<?php

namespace BlueFission\Prototypes;

use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Behavioral\Behaviors\State;

/**
 * Phase
 *
 * A state-bound segment of a routine. Its constituent Behaviors collectively
 * define the routine applicable to that phase; execution and state progression
 * are delegated to the owning runtime.
 */
class Phase extends Behavior
{
    use HasRoutines;
    use Context;

    protected State $_state;

    public function __construct(
        string $name,
        State|string $state,
        int $priority = 0,
        bool $passive = true,
        bool $persistent = true,
        string $compositionMode = self::SEQUENCE_MODE
    ) {
        parent::__construct($name, $priority, $passive, $persistent);
        $this->_state = $state instanceof State ? $state : new State($state);
        $this->compositionMode($compositionMode);
    }

    /** Get or replace the state that defines this Phase. */
    public function state(?State $state = null): State|static
    {
        if ($state === null) {
            return $this->_state;
        }

        $this->_state = $state;

        return $this;
    }

    /**
     * Return a descriptive view of this state-bound routine segment.
     * Context values remain live and retain their original identity; use
     * contextSnapshot() when a portable value representation is required.
     */
    public function phaseSnapshot(): array
    {
        $members = [];
        foreach ($this->routine() as $key => $behavior) {
            $members[$key] = $behavior instanceof self
                ? $behavior->phaseSnapshot()
                : (method_exists($behavior, 'activitySnapshot')
                    ? $behavior->activitySnapshot()
                    : (method_exists($behavior, 'phaseSnapshot')
                        ? $behavior->phaseSnapshot()
                        : [
                            'name' => $behavior->name(),
                            'priority' => $behavior->priority(),
                            'passive' => $behavior->is_passive(),
                            'persistent' => $behavior->is_persistent(),
                        ]));
        }

        return [
            'name' => $this->name(),
            'priority' => $this->priority(),
            'passive' => $this->is_passive(),
            'persistent' => $this->is_persistent(),
            'state' => $this->_state->name(),
            'context' => $this->contextData(),
            'composition_mode' => $this->compositionMode(),
            'behaviors' => $members,
        ];
    }
}
