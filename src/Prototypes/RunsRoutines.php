<?php

namespace BlueFission\Prototypes;

use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Prototypes\Phase;
use InvalidArgumentException;

/**
 * RunsRoutines
 *
 * Executes the routine definitions held by routine-bearing Behaviors.
 * This belongs to the executing Behavioral/Prototype object, never to the
 * Behavior that merely describes the routine.
 */
trait RunsRoutines
{
    /**
     * Dispatch the members of a routine through this object's normal
     * behavioral execution path.
     *
     * Each invocation is one pass. Repetition/loop policy belongs to the
     * routine package at the top of the execution stack, not to this trait.
     *
     * Sequence mode preserves the collection's declared order. Concurrent
     * mode makes no ordering or completion guarantee; members are submitted
     * through the same dispatcher path, which may be backed by an async
     * channel by the consuming object.
     *
     * @param Behavior $routine A Behavior that exposes HasRoutines.
     * @return static
     */
    public function runRoutines(Behavior $routine, mixed ...$args): static
    {
        if (!method_exists($routine, 'routine') || !method_exists($routine, 'compositionMode')) {
            throw new InvalidArgumentException('The supplied Behavior does not contain a routine.');
        }

        if ($routine instanceof Phase && !$this->phaseIsActive($routine)) {
            return $this;
        }

        foreach ($routine->routine() as $member) {
            if (!$member instanceof Behavior) {
                throw new InvalidArgumentException('Routine members must be Behavior instances.');
            }

            $this->runRoutineMember($member, $args);
        }

        return $this;
    }

    /**
     * Dispatch one routine member and expand nested routine definitions.
     *
     * Phase is a state-bound grouping: its body is traversed only while its
     * associated state is active. The Phase definition itself is not
     * performed as a state transition.
     *
     * @param array<int, mixed> $args
     */
    protected function runRoutineMember(Behavior $behavior, array $args = []): void
    {
        if ($behavior instanceof Phase) {
            if ($this->phaseIsActive($behavior)) {
                $this->runRoutines($behavior, ...$args);
            }

            return;
        }

        // Behaviors are definitions. Give the dispatcher an invocation copy
        // so target/context assignment cannot mutate the composed definition.
        $this->perform(clone $behavior, ...$args);

        if (method_exists($behavior, 'routine') && method_exists($behavior, 'compositionMode')) {
            $this->runRoutines($behavior, ...$args);
        }
    }

    protected function phaseIsActive(Phase $phase): bool
    {
        return method_exists($this, 'is')
            && $this->is($phase->state()->name());
    }
}
