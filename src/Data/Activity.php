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
 * nested Activities, arranged as a sequential or concurrent group. Composition
 * is descriptive; execution remains the responsibility of a behavioral carrier
 * and its existing dispatcher.
 */
class Activity extends Behavior
{
    use Pulse;
    use Exchange;

    /** @var Collection<Behavior> */
    protected Collection $_behaviors;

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

        if ($this->_behaviors->contains($behavior)) {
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

        return [
            'name' => $this->name(),
            'priority' => $this->priority(),
            'passive' => $this->is_passive(),
            'persistent' => $this->is_persistent(),
            'composition_mode' => $this->compositionMode(),
            'behaviors' => $children,
            'pulse' => $this->pulseSnapshot(),
            'exchange' => $this->exchangeSnapshot(),
            'lifecycle' => $this->lifecycle(),
        ];
    }
}
