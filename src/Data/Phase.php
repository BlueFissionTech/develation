<?php

namespace BlueFission\\Data;

use InvalidArgumentException;

/**
 * Phase
 *
 * A named, ordered lifecycle segment within an Activity. A Phase can contain
 * Behaviors and nested Activities using the same descriptive composition model.
 * Its position defines structural order; it does not represent runtime status
 * or cause lifecycle progression.
 */
class Phase extends Activity
{
    protected int $_position;

    public function __construct(
        string $name,
        int $position,
        int $priority = 0,
        bool $passive = true,
        bool $persistent = true,
        array $pulse = [],
        array $exchange = [],
        string $compositionMode = self::SEQUENCE_MODE
    ) {
        if ($position < 0) {
            throw new InvalidArgumentException('A phase position cannot be negative.');
        }

        parent::__construct(
            $name,
            $priority,
            $passive,
            $persistent,
            $pulse,
            $exchange,
            $compositionMode
        );

        $this->_position = $position;
    }

    /** Get or set this Phase's position in its parent Activity. */
    public function position(?int $position = null): int|static
    {
        if ($position === null) {
            return $this->_position;
        }

        if ($position < 0) {
            throw new InvalidArgumentException('A phase position cannot be negative.');
        }

        $this->_position = $position;

        return $this;
    }

    /** Return a portable description including this Phase's lifecycle position. */
    public function activitySnapshot(): array
    {
        return parent::activitySnapshot() + ['position' => $this->position()];
    }
}
