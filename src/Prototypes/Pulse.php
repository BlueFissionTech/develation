<?php

namespace BlueFission\Prototypes;

use BlueFission\Arr;

/**
 * Pulse
 *
 * Descriptive metadata for an atomic authored event or state mutation.
 * Scheduling, sequencing, blocking, and media execution belong to consumers.
 */
trait Pulse
{
    /** @var array<string, mixed> */
    protected array $_pulse = [];

    public function pulse(?array $pulse = null): array|static
    {
        if ($pulse === null) {
            return $this->_pulse;
        }

        $this->_pulse = $pulse;

        return $this;
    }

    public function pulseOption(string $name, mixed $value = null): mixed
    {
        if (func_num_args() === 1) {
            return $this->_pulse[$name] ?? null;
        }

        $this->_pulse[$name] = $value;

        return $this;
    }

    public function followup(?string $followup = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_pulse['followup'] ?? null;
        }

        return $this->pulseOption('followup', $followup);
    }

    public function delay(int|float|null $delay = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_pulse['delay'] ?? null;
        }

        return $this->pulseOption('delay', $delay);
    }

    public function duration(int|float|null $duration = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_pulse['duration'] ?? null;
        }

        return $this->pulseOption('duration', $duration);
    }

    public function lane(?string $lane = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_pulse['lane'] ?? null;
        }

        return $this->pulseOption('lane', $lane);
    }

    public function pulseSource(mixed $source = null): mixed
    {
        if (func_num_args() === 0) {
            return $this->_pulse['source'] ?? null;
        }

        return $this->pulseOption('source', $source);
    }

    public function pulseSnapshot(): array
    {
        return Arr::toArray($this->_pulse);
    }
}
