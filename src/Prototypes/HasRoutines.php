<?php

namespace BlueFission\Prototypes;

use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Collections\Collection;
use BlueFission\Str;
use BlueFission\Arr;
use InvalidArgumentException;

/**
 * HasRoutines
 *
 * Provides composition of a routine from individual Behaviors and nested
 * routine-bearing Behaviors. The collection is the routine; a Behavior is
 * one constituent, not a routine by itself.
 */
trait HasRoutines
{
    public const SEQUENCE_MODE = 'sequence';
    public const CONCURRENT_MODE = 'concurrent';

    protected string $_compositionMode = self::SEQUENCE_MODE;

    /** Get or set whether this routine's members are sequenced or concurrent. */
    public function compositionMode(?string $mode = null): string|static
    {
        if ($mode === null) {
            return $this->_compositionMode;
        }

        $mode = Str::make($mode)
            ->lower()
            ->trim()
            ->val();
        if (!Arr::has([self::SEQUENCE_MODE, self::CONCURRENT_MODE], $mode, true)) {
            throw new InvalidArgumentException("Unsupported routine composition mode '{$mode}'.");
        }

        $this->_compositionMode = $mode;

        return $this;
    }

    /** @var Collection<Behavior>|null */
    protected ?Collection $_routines = null;

    protected function routinesRegistry(): Collection
    {
        if (!$this->_routines instanceof Collection) {
            $this->_routines = new Collection();
        }

        return $this->_routines;
    }

    /**
     * Add a constituent Behavior to this routine.
     *
     * The key defaults to the Behavior name. The same object cannot be
     * inserted twice, and nested routine compositions cannot form cycles.
     */
    public function addBehavior(Behavior $behavior, ?string $key = null): static
    {
        if ($behavior === $this) {
            throw new InvalidArgumentException('A routine cannot contain itself.');
        }

        if ($this->containsBehaviorInstance($behavior)) {
            throw new InvalidArgumentException('A Behavior instance cannot be added to the same routine twice.');
        }

        if (method_exists($behavior, 'containsBehaviorInstance') && $behavior->containsBehaviorInstance($this)) {
            throw new InvalidArgumentException('Adding this Behavior would create a routine composition cycle.');
        }

        $key = $key ?? $behavior->name();
        if ($key === '') {
            throw new InvalidArgumentException('A routine member key cannot be empty.');
        }

        if ($this->routinesRegistry()->has($key)) {
            throw new InvalidArgumentException("A routine member already exists with key '{$key}'.");
        }

        $this->routinesRegistry()->add($behavior, $key);

        return $this;
    }

    public function removeBehavior(string $key): static
    {
        $this->routinesRegistry()->remove($key);

        return $this;
    }

    public function child(string $key): ?Behavior
    {
        $behavior = $this->routinesRegistry()->get($key);

        return $behavior instanceof Behavior ? $behavior : null;
    }

    /** Return the constituent Behaviors that together form this routine. */
    public function routine(): array
    {
        return $this->routinesRegistry()->toArray();
    }

    /** Backward-compatible accessor for the constituent Behaviors. */
    public function behaviors(): array
    {
        return $this->routine();
    }

    public function behaviorCount(): int
    {
        return $this->routinesRegistry()->size();
    }

    public function hasBehavior(string $name, bool $recursive = false): bool
    {
        foreach ($this->routine() as $behavior) {
            if ($behavior->name() === $name) {
                return true;
            }

            if ($recursive && method_exists($behavior, 'hasBehavior') && $behavior->hasBehavior($name, true)) {
                return true;
            }
        }

        return false;
    }

    /** Determine whether this composition already contains an exact Behavior instance. */
    public function containsBehaviorInstance(Behavior $candidate): bool
    {
        foreach ($this->routine() as $behavior) {
            if ($behavior === $candidate) {
                return true;
            }

            if (method_exists($behavior, 'containsBehaviorInstance')
                && $behavior->containsBehaviorInstance($candidate)) {
                return true;
            }
        }

        return false;
    }
}
