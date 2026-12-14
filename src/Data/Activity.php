<?php

namespace BlueFission\Data;

use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Prototypes\Proto;
use BlueFission\Prototypes\Pulse;
use BlueFission\Prototypes\Exchange;
use DateTimeImmutable;
use DateTimeInterface;

/**
 * Activity
 *
 * A lifecycle-bearing Behavior that can describe an atomic Pulse and its
 * associated Exchange. It remains a Behavior so existing dispatchers and
 * behavior collections can observe and handle it without a new runtime.
 */
class Activity extends Behavior
{
    use Pulse;
    use Exchange;

    /** @var array<int, array<string, mixed>> */
    protected array $_lifecycle = [];

    public function __construct(
        string $name,
        int $priority = 0,
        bool $passive = true,
        bool $persistent = true,
        array $pulse = [],
        array $exchange = []
    ) {
        parent::__construct($name, $priority, $passive, $persistent);
        $this->pulse($pulse);
        $this->exchange($exchange);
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
     * Return a portable description of this Behavior and its metadata.
     */
    public function activitySnapshot(): array
    {
        return [
            'name' => $this->name(),
            'priority' => $this->priority(),
            'passive' => $this->is_passive(),
            'persistent' => $this->is_persistent(),
            'pulse' => $this->pulseSnapshot(),
            'exchange' => $this->exchangeSnapshot(),
            'lifecycle' => $this->lifecycle(),
        ];
    }
}
