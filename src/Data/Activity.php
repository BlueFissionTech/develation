<?php

namespace BlueFission\\Data;

use BlueFission\\Behavioral\\Behaviors\\Behavior;
use BlueFission\\Prototypes\\Pulse;
use BlueFission\\Prototypes\\Exchange;
use BlueFission\\Prototypes\\HasRoutines;
use BlueFission\\Prototypes\\Phase;
use BlueFission\\Str;
use BlueFission\\Arr;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * Activity
 *
 * A system/data-layer Behavior whose constituent Behaviors form a routine
 * represented in the information and process graph.
 */
class Activity extends Behavior
{
    use HasRoutines;
    use Pulse;
    use Exchange;

    public const SEQUENCE_MODE = 'sequence';
    public const CONCURRENT_MODE = 'concurrent';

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
        $this->compositionMode($compositionMode);
        $this->pulse($pulse);
        $this->exchange($exchange);
    }

    /** Get or set the execution relationship among this Activity's routine members. */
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

    public function lifecycle(?array $lifecycle = null): array|static
    {
        if ($lifecycle === null) {
            return $this->_lifecycle;
        }

        $this->_lifecycle = $lifecycle;

        return $this;
    }

    /** Record an observed lifecycle event; this does not execute or advance the Activity. */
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

    /** Return a portable description of this Activity and its composed routine. */
    public function activitySnapshot(): array
    {
        $members = [];
        foreach ($this->routine() as $key => $behavior) {
            $members[$key] = $behavior instanceof self
                ? $behavior->activitySnapshot()
                : ($behavior instanceof Phase
                    ? $behavior->phaseSnapshot()
                    : [
                        'name' => $behavior->name(),
                        'priority' => $behavior->priority(),
                        'passive' => $behavior->is_passive(),
                        'persistent' => $behavior->is_persistent(),
                    ]);
        }

        return [
            'name' => $this->name(),
            'priority' => $this->priority(),
            'passive' => $this->is_passive(),
            'persistent' => $this->is_persistent(),
            'composition_mode' => $this->compositionMode(),
            'behaviors' => $members,
            'pulse' => $this->pulseSnapshot(),
            'exchange' => $this->exchangeSnapshot(),
            'lifecycle' => $this->lifecycle(),
        ];
    }
}
