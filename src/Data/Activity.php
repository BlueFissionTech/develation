<?php

namespace BlueFission\Data;

use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Collections\Collection;
use BlueFission\Prototypes\Pulse;
use BlueFission\Prototypes\Exchange;
use BlueFission\Str;
use BlueFission\Arr;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Activity
 *
 * A composable Behavior definition. It can contain individual Behaviors and
 * nested Activities, arranged as a sequential or concurrent group. Phases
 * describe its lifecycle structure; neither composition nor phases execute.
 */
class Activity extends Behavior
{
    use Pulse;
    use Exchange;

    /** @var Collection<Behavior> */
    protected Collection $_behaviors;

    /** @var Collection<Phase> */
    protected Collection $_phases;

    public const SEQUENCE_MODE = 'sequence';
    public const CONCURRENT_MODE = 'concurrent';

    /** @var string */
    protected string $_compositionMode = self::SEQUENCE_MODE;

    /** @var array<int, array<string, mixed>> */
    protected array $_lifecycle = [];

    public function __construct(
        string $name,
        int $priority = 0,
        bool $passive = true,
        bool $persistent = true,
        array $pulse = [],
        array $exchange = [],
        string $compositionMode = self::SEQUENCE_MODE
    ) {
        parent::__construct($name, $priority, $passive, $persistent);
        $this->_behaviors = new Collection();
        $this->_phases = new Collection();
        $this->compositionMode($compositionMode);
        $this->pulse($pulse);
        $this->exchange($exchange);
    }

    /**
     * Get or set the execution relationship among this Activity's children.
     * Nested Activities provide composition of mixed sequential/concurrent groups.
     *
     * @return string|static
     */
    public function compositionMode(?string $mode = null): string|static
    {
        if ($mode === null) {
            return $this->_compositionMode;
        }

        $mode = Str::make($mode)->lower()->trim()->val();
        if (!Arr::has([self::SEQUENCE_MODE, self::CONCURRENT_MODE], $mode, true)) {
            throw new InvalidArgumentException("Unsupported activity composition mode '{$mode}'.");
        }

        $this->_compositionMode = $mode;

        return $this;
    }

    /**
     * Add a Behavior or nested Activity to this composition.
     *
     * The key defaults to the child's name. Keys are unique within this
     * Activity; the same Behavior instance cannot be added twice.
     */
    public function addBehavior(Behavior $behavior, ?string $key = null): static
    {
        if ($behavior === $this) {
            throw new InvalidArgumentException('An Activity cannot contain itself.');
        }

        if ($behavior instanceof self && $behavior->containsActivity($this)) {
            throw new InvalidArgumentException('Adding this Activity would create a composition cycle.');
        }

        $key = $key ?? $behavior->name();
        if ($key === '') {
            throw new InvalidArgumentException('A composition key cannot be empty.');
        }

        if ($this->_behaviors->has($key)) {
            throw new InvalidArgumentException("An Activity child already exists with key '{$key}'.");
        }

        if (in_array($behavior, $this->_behaviors->toArray(), true)) {
            throw new InvalidArgumentException('A Behavior instance cannot be added to the same Activity twice.');
        }

        $this->_behaviors->add($behavior, $key);

        return $this;
    }

    /** Remove a child by its composition key. */
    public function removeBehavior(string $key): static
    {
        $this->_behaviors->remove($key);

        return $this;
    }

    /** Retrieve a child by its composition key. */
    public function child(string $key): ?Behavior
    {
        $behavior = $this->_behaviors->get($key);

        return $behavior instanceof Behavior ? $behavior : null;
    }

    /**
     * Return the child collection as an associative array.
     *
     * @return array<string|int, Behavior>
     */
    public function behaviors(): array
    {
        return $this->_behaviors->toArray();
    }

    /** Return the number of direct children. */
    public function behaviorCount(): int
    {
        return $this->_behaviors->count();
    }

    /** Determine whether this Activity contains a named Behavior directly or recursively. */
    public function hasBehavior(string $name, bool $recursive = false): bool
    {
        foreach ($this->_behaviors->toArray() as $behavior) {
            if ($behavior->name() === $name) {
                return true;
            }

            if ($recursive && $behavior instanceof self && $behavior->hasBehavior($name, true)) {
                return true;
            }
        }

        return false;
    }

    /** Determine whether a candidate Activity is already nested below this one. */
    protected function containsActivity(Activity $candidate): bool
    {
        foreach ($this->_behaviors->toArray() as $behavior) {
            if ($behavior === $candidate) {
                return true;
            }

            if ($behavior instanceof self && $behavior->containsActivity($candidate)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Add a lifecycle phase. Phase order is determined by its position, not
     * by insertion order. Equal positions retain their insertion order.
     */
    public function addPhase(Phase $phase, ?string $key = null): static
    {
        $key = $key ?? $phase->name();
        if ($key === '') {
            throw new InvalidArgumentException('A phase key cannot be empty.');
        }

        if ($this->_phases->has($key)) {
            throw new InvalidArgumentException("An Activity phase already exists with key '{$key}'.");
        }

        if (in_array($phase, $this->_phases->toArray(), true)) {
            throw new InvalidArgumentException('A Phase instance cannot be added to the same Activity twice.');
        }

        $this->_phases->add($phase, $key);

        return $this;
    }

    /** Remove a lifecycle phase by its key. */
    public function removePhase(string $key): static
    {
        $this->_phases->remove($key);

        return $this;
    }

    /** Retrieve a direct lifecycle phase by key or phase name. */
    public function phase(string $key): ?Phase
    {
        $phase = $this->_phases->get($key);
        if ($phase instanceof Phase) {
            return $phase;
        }

        foreach ($this->_phases->toArray() as $candidate) {
            if ($candidate instanceof Phase && $candidate->name() === $key) {
                return $candidate;
            }
        }

        return null;
    }

    /**
     * Return phases ordered by their declared position.
     *
     * @return array<string|int, Phase>
     */
    public function phases(): array
    {
        $phases = $this->_phases->toArray();
        uasort($phases, static fn (Phase $a, Phase $b): int => $a->position() <=> $b->position());

        return $phases;
    }

    /** Return the number of direct lifecycle phases. */
    public function phaseCount(): int
    {
        return $this->_phases->count();
    }

    /**
     * Describe the phase following the supplied phase. This is structural
     * navigation only; it does not advance lifecycle state.
     */
    public function nextPhase(Phase|string $phase): ?Phase
    {
        $current = $phase instanceof Phase ? $phase : $this->phase($phase);
        if (!$current) {
            return null;
        }

        $phases = array_values($this->phases());
        foreach ($phases as $index => $candidate) {
            if ($candidate === $current) {
                return $phases[$index + 1] ?? null;
            }
        }

        return null;
    }

    /**
     * Return or replace the recorded lifecycle entries.
     */
    public function lifecycle(?array $lifecycle = null): array|static
    {
        if ($lifecycle === null) {
            return $this->_lifecycle;
        }

        $this->_lifecycle = $lifecycle;

        return $this;
    }

    /**
     * Record an observed lifecycle phase; this does not execute or advance it.
     */
    public function recordLifecycle(
        string $phase,
        ?DateTimeInterface $at = null,
        array $meta = []
    ): static {
        $this->_lifecycle[] = [
            'phase' => $phase,
            'at' => ($at ?? new DateTimeImmutable())->format(DateTimeInterface::ATOM),
            'meta' => $meta,
        ];

        return $this;
    }

    /**
     * Return a portable description of this Behavior and its composition.
     */
    public function activitySnapshot(): array
    {
        $children = [];
        foreach ($this->_behaviors->toArray() as $key => $behavior) {
            $children[$key] = $behavior instanceof self
                ? $behavior->activitySnapshot()
                : [
                    'name' => $behavior->name(),
                    'priority' => $behavior->priority(),
                    'passive' => $behavior->is_passive(),
                    'persistent' => $behavior->is_persistent(),
                ];
        }

        $phases = [];
        foreach ($this->phases() as $key => $phase) {
            $phases[$key] = $phase->activitySnapshot();
        }

        return [
            'name' => $this->name(),
            'priority' => $this->priority(),
            'passive' => $this->is_passive(),
            'persistent' => $this->is_persistent(),
            'composition_mode' => $this->compositionMode(),
            'behaviors' => $children,
            'phases' => $phases,
            'pulse' => $this->pulseSnapshot(),
            'exchange' => $this->exchangeSnapshot(),
            'lifecycle' => $this->lifecycle(),
        ];
    }
}
