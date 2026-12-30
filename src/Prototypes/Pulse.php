<?php

namespace BlueFission\Prototypes;

use BlueFission\Behavioral\Behaviors\Behavior;

/**
 * Pulse
 *
 * An immediate, stateless informative carrier. A Pulse is a Signal-bearing
 * environmental prototype, but Signal itself does not require an event,
 * spatial phenomenon, or delivery mechanism.
 */
class Pulse extends Behavior
{
    use HasRoutines;
    use Signal;

    protected ?string $_lane = null;
    protected int|float|null $_duration = null;
    protected int|float|null $_delay = null;

    public function __construct(
        string $name,
        int $priority = 0,
        bool $passive = true,
        bool $persistent = false,
        string $compositionMode = self::SEQUENCE_MODE
    ) {
        parent::__construct($name, $priority, $passive, $persistent);
        $this->compositionMode($compositionMode);
    }

    public function source(mixed ...$source): mixed
    {
        return $source === [] ? $this->signalSource() : $this->signalSource($source[0]);
    }

    public function pulseSource(mixed ...$source): mixed
    {
        return $this->source(...$source);
    }

    public function lane(?string $lane = null): string|static|null
    {
        if (func_num_args() === 0) return $this->_lane;
        $this->_lane = $lane;
        return $this;
    }

    public function duration(int|float|null $duration = null): int|float|static|null
    {
        if (func_num_args() === 0) return $this->_duration;
        $this->_duration = $duration;
        return $this;
    }

    public function delay(int|float|null $delay = null): int|float|static|null
    {
        if (func_num_args() === 0) return $this->_delay;
        $this->_delay = $delay;
        return $this;
    }

    /**
     * Duration and delay are descriptive metadata, not scheduling instructions.
     * The embedded signal values remain live; use signalSnapshot() when a
     * portable value representation is required.
     */
    public function pulseSnapshot(): array
    {
        $members = [];
        foreach ($this->routine() as $key => $behavior) {
            $members[$key] = [
                'name' => $behavior->name(),
                'priority' => $behavior->priority(),
                'passive' => $behavior->is_passive(),
                'persistent' => $behavior->is_persistent(),
            ];
        }

        return [
            'name' => $this->name(),
            'priority' => $this->priority(),
            'passive' => $this->is_passive(),
            'persistent' => $this->is_persistent(),
            'composition_mode' => $this->compositionMode(),
            'signal' => [
                'payload' => $this->signalPayload(),
                'source' => $this->signalSource(),
                'channel' => $this->signalChannel(),
                'strength' => $this->signalStrength(),
                'metadata' => $this->signalMetadata(),
            ],
            'lane' => $this->_lane,
            'duration' => $this->_duration,
            'delay' => $this->_delay,
            'behaviors' => $members,
        ];
    }
}
