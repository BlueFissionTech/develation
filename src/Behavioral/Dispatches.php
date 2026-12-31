<?php

namespace BlueFission\Behavioral;

use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Behaviors\Handler;
use BlueFission\Behavioral\Behaviors\HandlerCollection;
use BlueFission\Behavioral\Behaviors\BehaviorCollection;
use InvalidArgumentException;

/**
 * Trait Dispatches is used to dispatch events and handlers
 * To be paired with IDispatcher
 */
trait Dispatches
{
    /**
     * Holds a collection of behaviors
     *
     * @var BehaviorCollection
     */
    protected $_behaviors;

    /**
     * Holds a collection of handlers
     *
     * @var HandlerCollection
     */
    protected $_handlers;

    /**
     * Whether dispatcher collections have been initialized.
     */
    protected bool $_dispatchesInitialized = false;

    /**
     * Whether dispatcher finalization has already occurred.
     */
    protected bool $_dispatchesFinalized = false;

    /**
     * Initialize dispatcher capabilities.
     *
     * This method prepares the collections and emits a capability-scoped
     * INITIALIZED event. It does not imply that a resource or payload was loaded.
     */
    public function initializeDispatches(?HandlerCollection $handlers = null): static
    {
        if ($this->_dispatchesInitialized) {
            return $this;
        }

        $this->_behaviors = new BehaviorCollection();
        $this->_handlers = $handlers ?? new HandlerCollection();
        $this->_dispatchesInitialized = true;
        $this->_dispatchesFinalized = false;

        $this->trigger(Event::INITIALIZED, new Meta(
            when: Event::INITIALIZED,
            info: 'Dispatcher capability initialized.',
            data: [
                'capability' => 'dispatches',
                'stage' => 'initialized',
                'operation' => 'initialize',
            ],
            src: $this
        ));

        return $this;
    }

    /**
     * Make one dispatcher finalization attempt.
     *
     * The finalized flag is set before handlers are notified. If a handler throws,
     * the exception propagates and the finalization event is not retried.
     * Hosts should call this from their own explicit shutdown lifecycle.
     */
    public function finalizeDispatches(): static
    {
        if (!$this->_dispatchesInitialized || $this->_dispatchesFinalized) {
            return $this;
        }

        $this->_dispatchesFinalized = true;

        $this->trigger(Event::FINALIZED, new Meta(
            when: Event::FINALIZED,
            info: 'Dispatcher capability finalized.',
            data: [
                'capability' => 'dispatches',
                'stage' => 'finalized',
                'operation' => 'finalize',
            ],
            src: $this
        ));

        return $this;
    }


    /**
     * Adds a behavior to the behavior collection and creates a callback to trigger the behavior if specified.
     *
     * @param Behavior|string $behavior The behavior to be added. Can be a string or an instance of Behavior.
     * @param callable|null $callback The callback to trigger the behavior if specified to add as a handler for the behavior.
     *
     * @throws InvalidArgumentException if the behavior is not a string or an instance of Behavior.
     */
    public function behavior($behavior, $callback = null): IDispatcher
    {
        if (is_string($behavior) && !empty($behavior)) {
            $behavior = new Behavior($behavior);
        }

        if (!($behavior instanceof Behavior)) {
            $this->trigger(Event::EXCEPTION);
            throw new InvalidArgumentException("Invalid Behavior Type");
        }

        $this->_behaviors->add($behavior);

        if ($callback) {
            try {
                $this->handler(new Handler($behavior, $callback));
            } catch (InvalidArgumentException $e) {
                $this->trigger(Event::ERROR);
                error_log($e->getMessage());
            }
        }

        return $this;
    }

    /**
     * When, an alias for behavior, adds a behavior to the behavior collection and creates a callback to trigger the behavior if specified.
     *
     * @param Behavior|string $behavior The behavior to be added. Can be a string or an instance of Behavior.
     * @param callable $callback The callback to trigger the behavior if specified to add as a handler for the behavior.
     *
     * @throws InvalidArgumentException if the behavior is not a string or an instance of Behavior.
     */
    public function when($behavior, callable $callback): IDispatcher
    {
        return $this->behavior($behavior, $callback);
    }

    /**
     * Relay selected behavior notifications from another dispatcher.
     *
     * The source event arguments are intentionally not forwarded.
     *
     * @param IDispatcher $otherObject The source dispatcher.
     * @param mixed $behaviors The behaviors to relay.
     */
    public function relay(IDispatcher $otherObject, $behaviors): IDispatcher
    {
        if (!is_array($behaviors)) {
            $behaviors = [$behaviors];
        }

        foreach ($behaviors as $behavior) {
            $otherObject->when($behavior, function () use ($behavior) {
                $this->dispatch($behavior);
            });
        }

        return $this;
    }

    /**
     * Backwards-compatible alias for relay().
     */
    public function echo(IDispatcher $otherObject, $behaviors): IDispatcher
    {
        return $this->relay($otherObject, $behaviors);
    }

    /**
     * Adds a handler to the handler collection.
     *
     * @param Handler $handler The handler to be added.
     */
    public function handler($handler): IDispatcher
    {
        if ($this->_behaviors->has($handler->name())) {
            $this->_handlers->add($handler);
        }

        return $this;
    }

    /**
     * Triggers a behavior by calling the trigger method with the behavior and arguments specified.
     *
     * @param mixed $behavior The behavior to be triggered. Can be a string or an instance of Behavior.
     * @param mixed|null $args The arguments to pass to the trigger method.
     */
    public function dispatch($behavior, $args = null): IDispatcher
    {
        if (is_string($behavior)) {
            $behavior = new Behavior($behavior);
        }

        if (!is_array($args) && !($args instanceof Meta)) {
            $args = [$args];
        }

        $this->trigger($behavior, $args);

        if (method_exists($this, '_dispatch')) {
            $this->_dispatch($behavior, $args);
        }

        return $this;
    }

    /**
     * Triggers a behavior by raising the behavior in the handler collection.
     *
     * @param Behavior $behavior The behavior to be triggered.
     * @param mixed|null $args The arguments to pass to the handler.
     */
    protected function trigger($behaviors, $args = null): IDispatcher
    {
        if (!is_array($behaviors)) {
            $behaviors = [$behaviors];
        }

        foreach ($behaviors as $behavior) {
            if (method_exists($this, 'traceEnabled') && $this->traceEnabled() && method_exists($this, 'captureTraceBehavior')) {
                try {
                    $this->captureTraceBehavior($behavior, $args);
                } catch (\Throwable $exception) {
                    // Optional trace capture must not replace the host behavior.
                }
            }
            if ($this->_handlers != null) {
                $this->_handlers->raise($behavior, $this, $args);
            }
        }

        return $this;
    }
}
