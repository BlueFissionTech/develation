<?php

namespace BlueFission\Behavioral;

use BlueFission\Val;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Obj;
use BlueFission\Collections\Collection;
use BlueFission\Exceptions\NotImplementedException;
use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Prototypes\RunsRoutines;
use InvalidArgumentException;

/**
 * Trait Behaves
 *
 * A Behaves is an extension of the Dispatches trait that provides
 * additional behaviors and control structures for managing the state
 * of objects.
 *
 * To be paired with IBehavioral
 *
 * @package BlueFission\Behavioral
 */
trait Behaves
{
    use Dispatches;
    /**
     * Collection to store history of performed behaviors.
     *
     * @var Collection
     */
    protected $_history;

    /**
     * Collection to store the current state of the object.
     *
     * @var Collection
     */
    protected $_state;

    /**
     * Determines whether the object can have multiple states at once.
     *
     * @var bool
     */
    protected $_multistate = true;

    /**
     * Whether behavioral capabilities have been initialized.
     */
    protected bool $_behavesInitialized = false;

    /** Whether behavioral initialization is currently in progress. */
    protected bool $_behavesInitializing = false;

    /** Whether behavioral initialization failed and cannot safely be retried. */
    protected bool $_behavesInitializationFailed = false;

    /** Whether behavioral finalization has been attempted. */
    protected bool $_behavesFinalized = false;

    /**
     * Initialize behavioral capabilities after the host has established its
     * own foundational state.
     */
    public function initializeBehaves(?\BlueFission\Behavioral\Behaviors\HandlerCollection $handlers = null): static
    {
        if ($this->_behavesInitializing) {
            throw new \\LogicException('Behavioral initialization is already in progress.');
        }

        if ($this->_behavesInitialized) {
            return $this;
        }

        if ($this->_behavesInitializationFailed) {
            throw new \LogicException(
                'Behavioral initialization previously failed; this object cannot be safely reinitialized.'
            );
        }

        if ($this->_behavesInitializing) {
            throw new \LogicException('Behavioral initialization is already in progress.');
        }

        $this->_behavesInitializing = true;

        try {
            $this->initializeDispatches($handlers);
            $this->_history = new Collection();
            $this->_state = new Collection();

            // Register built-in and host-overridable behaviors before lifecycle events.
            $this->init();
            $this->perform(State::DRAFT);
            $this->perform(State::INITIALIZING, new Meta(
                when: State::INITIALIZING,
                info: 'Behavioral capability initialization started.',
                data: [
                    'capability' => 'behaves',
                    'stage' => 'initializing',
                    'operation' => 'initialize',
                ],
                src: $this
            ));

            $this->_behavesInitialized = true;
            $this->_behavesFinalized = false;

            $this->perform(Event::INITIALIZED, new Meta(
                when: Event::INITIALIZED,
                info: 'Behavioral capability initialized.',
                data: [
                    'capability' => 'behaves',
                    'stage' => 'initialized',
                    'operation' => 'initialize',
                ],
                src: $this
            ));

            $this->_behavesInitializing = false;
        } catch (\Throwable $exception) {
            $this->_behavesInitialized = false;
            $this->_behavesInitializing = false;
            $this->_behavesInitializationFailed = true;

            throw $exception;
        }

        return $this;
    }

    /**
     * Explicitly finalize behavioral and dispatcher capabilities.
     */
    public function finalizeBehaves(): static
    {
        if (!$this->_behavesInitialized || $this->_behavesFinalized) {
            return $this;
        }

        // Finalization is an at-most-once attempt. A handler failure is propagated,
        // but must not prevent the composed dispatcher capability from finalizing.
        $this->_behavesFinalized = true;
        $failure = null;

        try {
            $this->perform(State::FINALIZING, new Meta(
                when: State::FINALIZING,
                info: 'Behavioral capability finalization started.',
                data: [
                    'capability' => 'behaves',
                    'stage' => 'finalizing',
                    'operation' => 'finalize',
                ],
                src: $this
            ));

            $this->perform(Event::FINALIZED, new Meta(
                when: Event::FINALIZED,
                info: 'Behavioral capability finalized.',
                data: [
                    'capability' => 'behaves',
                    'stage' => 'finalized',
                    'operation' => 'finalize',
                ],
                src: $this
            ));
        } catch (\Throwable $exception) {
            $failure = $exception;
        }

        try {
            $this->finalizeDispatches();
        } catch (\Throwable $exception) {
            $failure ??= $exception;
        }

        if ($failure !== null) {
            throw $failure;
        }

        return $this;
    }

    /**
 * Performs one or more behaviors on the object.
 *
 * @param string|Behavior|array $behavior The behavior(s) to perform
 * @return IDispatcher
 */
    public function perform(): IDispatcher
    {
        $args = func_get_args();
        $behaviors = array_shift($args);

        if (!Arr::is($behaviors)) {
            $behaviors = [$behaviors];
        }

        foreach ($behaviors as $behavior) {
            $this->_execute($behavior, $args);
        }

        return $this;
    }

    /**
     * Executes a behavior on the object.
     *
     * @param string|Behavior $behavior The behavior to perform.
     * @throws InvalidArgumentException If an invalid behavior type is passed.
     * @throws NotImplementedException If the behavior is not implemented.
     */
    private function _execute($behavior, $args = [])
    {
        if (Str::is($behavior)) {
            $behaviorName = Str::grab();
        } elseif (!($behavior instanceof Behavior)) {
            $this->trigger(Event::EXCEPTION);
            throw new InvalidArgumentException("Invalid Behavior Type");
        } else {
            $behaviorName = $behavior->name();
        }

        $registeredBehavior = $behavior instanceof Behavior
            ? $behavior
            : ($this->_behaviors ? $this->_behaviors->get($behaviorName) : null);

        // State transitions remain legal while busy so an executing action
        // can still report its terminal state. New actions remain blocked.
        if ($this->is(State::BUSY) && !($registeredBehavior instanceof State)) {
            $this->dispatch([Event::BLOCKED, Event::MESSAGE], new Meta(info: "Object is busy"));

            return;
        }

        if ($this->can($behaviorName)) {
            $behavior = ($behavior instanceof Behavior) ? $behavior : $this->_behaviors->get($behaviorName);

            if (!$behavior) {
                return $this;
            }

            if ($behavior->target == null) {
                $behavior->target = $this;
            }

            if ($behavior->context == null) {
                $behavior->context = $args;
            }

            $this->_history->add($behaviorName, $behaviorName);

            if (count($args) === 1 && $args[0] instanceof Meta) {
                $args = $args[0];
            }

            // State behaviors describe state, while actions describe intent. They
            // must not share the same persistence semantics.
            if ($behavior instanceof State && $behavior->is_persistent()) {
                $previousStates = array_values($this->_state->toArray());
                $alreadyActive = $this->_state->has($behaviorName);
                $transitionContext = $args instanceof Meta ? $args->data : [];
                $transitionInitiator = $transitionContext['action'] ?? $behaviorName;

                if (!$alreadyActive) {
                    $changingMeta = new Meta(
                        when: State::STATE_CHANGING,
                        info: 'Object state transition started.',
                        data: [
                            'from' => $previousStates,
                            'to' => $behaviorName,
                            'initiated_by' => $transitionInitiator,
                            'context' => $transitionContext,
                            'stage' => 'changing',
                            'operation' => 'state_transition',
                        ],
                        src: $this
                    );

                    $this->dispatch(State::STATE_CHANGING, $changingMeta);

                    if (!$this->_multistate) {
                        $this->_state->clear();
                    }

                    $this->_state->add($behaviorName, $behaviorName);

                    $changedMeta = new Meta(
                        when: Event::STATE_CHANGED,
                        info: 'Object state transition completed.',
                        data: [
                            'from' => $previousStates,
                            'to' => $behaviorName,
                            'initiated_by' => $transitionInitiator,
                            'context' => $transitionContext,
                            'stage' => 'changed',
                            'operation' => 'state_transition',
                        ],
                        src: $this
                    );

                    $this->dispatch(Event::STATE_CHANGED, $changedMeta);
                }
            }

            if ($behavior instanceof Action) {
                $actionArguments = $args;
                $actionContext = $args instanceof Meta ? $args->data : $args;
                $intentMeta = new Meta(
                    when: Event::ACTION_INITIATED,
                    info: 'Action intent initiated.',
                    data: [
                        'action' => $behaviorName,
                        'context' => $actionContext,
                        'stage' => 'initiated',
                        'operation' => 'perform',
                    ],
                    src: $this
                );

                $this->trigger(Event::ACTION_INITIATED, $intentMeta);
                $this->halt([State::ACTION_COMPLETED, State::ERROR_STATE]);
                if (!$this->is(State::PERFORMING_ACTION)) {
                    $this->perform(State::PERFORMING_ACTION, $intentMeta);
                }

                try {
                    // Actions describe intent initiated by the host object.
                    // The host method owns the operation; registered handlers and
                    // an optional _dispatch() hook provide extension points.
                    // Neither is required for the action to be considered executed.
                    $this->dispatch($behavior, $actionArguments);
                } catch (\Throwable $exception) {
                    $failureMeta = new Meta(
                        when: Event::ACTION_FAILED,
                        info: 'Action execution failed.',
                        data: [
                            'action' => $behaviorName,
                            'context' => $actionContext,
                            'stage' => 'failed',
                            'operation' => 'perform',
                            'exception' => get_class($exception),
                            'message' => $exception->getMessage(),
                        ],
                        src: $this
                    );

                    $this->trigger(Event::ACTION_FAILED, $failureMeta);
                    $this->perform(State::ERROR_STATE, $failureMeta);

                    throw $exception;
                }

                $outcomeMeta = new Meta(
                    when: Event::ACTION_PERFORMED,
                    info: 'Action completed successfully.',
                    data: [
                        'action' => $behaviorName,
                        'context' => $actionContext,
                        'stage' => 'completed',
                        'operation' => 'perform',
                    ],
                    src: $this
                );

                $this->trigger(Event::ACTION_PERFORMED, $outcomeMeta);
                $this->perform(State::ACTION_COMPLETED, $outcomeMeta);

                return $this;;
            }

            // Events and ordinary behaviors are dispatched without action
            // completion semantics.
            $this->dispatch($behavior, $args);

        } else {
            $this->trigger([Event::EXCEPTION]);
            throw new NotImplementedException("Behavior '{$behaviorName}' is not implemented in ". get_class($this) .".");
        }
    }

    /**
     * Check if the behavior can be performed.
     *
     * @param string $behaviorName The name of the behavior.
     *
     * @return bool True if the behavior can be performed, false otherwise.
     */
    public function can($behaviorName)
    {
        if (!$this->_behaviors || !$this->_state) {
            return false;
        }

        $registeredBehavior = $this->_behaviors->get($behaviorName);
        $isState = $registeredBehavior instanceof State;

        return ($registeredBehavior !== null || $this->is(State::DRAFT))
            && (!$this->is(State::BUSY) || $isState);
    }

    /**
     * Check if the object has a specific behavior.
     *
     * @param string $behaviorName The name of the behavior to check for.
     *
     * @return mixed The last behavior if $behaviorName is null,
     * 				true if the object has the behavior,
     * 				false otherwise.
     */
    public function is($behaviorName = null)
    {
        if (!$this->_state) {
            return false;
        }

        if ($behaviorName) {
            return $this->_state->has($behaviorName);
        }

        return $this->_state->last();
    }

    /**
     * Removes one or more behaviors from the active state list.
     *
     * @param string|array $behaviorName The behavior(s) to halt
     * @return IDispatcher
     */
    public function halt($behaviorName): IDispatcher
    {
        if (!$this->_state) {
            return $this;
        }

        if (!is_array($behaviorName)) {
            $behaviorName = [$behaviorName];
        }

        $previousStates = array_values($this->_state->toArray());
        $removedStates = array_values(array_filter(
            $behaviorName,
            fn($behavior) => $this->_state->has($behavior)
        ));

        if (!$removedStates) {
            return $this;
        }

        $nextStates = array_values(array_diff($previousStates, $removedStates));
        $metaData = [
            'from' => $previousStates,
            'to' => $nextStates,
            'removed' => $removedStates,
            'initiated_by' => 'halt',
            'operation' => 'state_halt',
        ];

        $this->dispatch(State::STATE_CHANGING, new Meta(
            when: State::STATE_CHANGING,
            info: 'Object state removal started.',
            data: $metaData + ['stage' => 'changing'],
            src: $this
        ));

        foreach ($removedStates as $behavior) {
            $this->_state->remove($behavior);
        }

        $this->dispatch(Event::STATE_CHANGED, new Meta(
            when: Event::STATE_CHANGED,
            info: 'Object state removal completed.',
            data: $metaData + ['stage' => 'changed'],
            src: $this
        ));

        return $this;
    }

    /**
     * Initialize the object.
     */
    protected function init()
    {
        // Basic system events
        $this->behavior(new Event(Event::LOAD));
        $this->behavior(new Event(Event::UNLOAD));
        $this->behavior(new Event(Event::ACTIVATED));
        $this->behavior(new Event(Event::CHANGE));
        $this->behavior(new Event(Event::STARTED));
        $this->behavior(new Event(Event::COMPLETE));
        $this->behavior(new Event(Event::SUCCESS));
        $this->behavior(new Event(Event::FAILURE));
        $this->behavior(new Event(Event::MESSAGE));
        $this->behavior(new Event(Event::BLOCKED));
        $this->behavior(new Event(Event::CLEAR_DATA));
        $this->behavior(new Event(Event::CONNECTED), function ($behavior) {
            $this->halt(State::CONNECTING);
            $this->perform(State::CONNECTED);
        });
        $this->behavior(new Event(Event::DISCONNECTED), function ($behavior) {
            $this->halt(State::CONNECTED);
            $this->halt(State::DISCONNECTING);
            $this->perform(State::DISCONNECTED);
        });

        // CRUD operations
        $this->behavior(new Event(Event::READ), function ($behavior) {
            $this->halt(State::READING);
        });
        $this->behavior(new Event(Event::CREATED), function ($behavior) {
            $this->halt(State::SAVING);
            $this->halt(State::CREATING);
        });
        $this->behavior(new Event(Event::UPDATED), function ($behavior) {
            $this->halt(State::SAVING);
            $this->halt(State::UPDATING);
        });
        $this->behavior(new Event(Event::SAVED), function ($behavior) {
            $this->halt(State::SAVING);
        });
        $this->behavior(new Event(Event::DELETED), function ($behavior) {
            $this->halt(State::DELETING);
        });

        // Data transmission
        $this->behavior(new Event(Event::SENT), function ($behavior) {
            $this->halt(State::SENDING);
        });
        $this->behavior(new Event(Event::RECEIVED), function ($behavior) {
            $this->halt(State::RECEIVING);
        });

        // State changes
        $this->behavior(new Event(Event::STATE_CHANGED));

        // More granular system events
        $this->behavior(new Event(Event::AUTHENTICATED), function ($behavior) {
            $this->halt(State::AUTHENTICATING);
            $this->perform(State::AUTHENTICATED);
        });
        $this->behavior(new Event(Event::AUTHENTICATION_FAILED), function ($behavior) {
            $this->halt(State::AUTHENTICATING);
            $this->perform(State::UNAUTHENTICATED);
        });
        $this->behavior(new Event(Event::SESSION_STARTED), function ($behavior) {
            $this->halt(State::SESSION_STARTING);
        });
        $this->behavior(new Event(Event::SESSION_ENDED), function ($behavior) {
            $this->halt(State::SESSION_ENDING);
        });

        // Error and Exception Handling
        $this->behavior(new Event(Event::ERROR));
        $this->behavior(new Event(Event::EXCEPTION));

        // More specific application events
        $this->behavior(new Event(Event::CONFIGURED), function ($behavior) {
            $this->halt(State::CONFIGURING);
        });
        $this->behavior(new Event(Event::INITIALIZED), function ($behavior) {
            $this->halt(State::INITIALIZING);
        });
        $this->behavior(new Event(Event::FINALIZED), function ($behavior) {
            $this->halt(State::FINALIZING);
        });

        // Custom application logic
        $this->behavior(new Event(Event::STOPPED), function ($behavior) {
            $this->halt(State::RUNNING);
        });
        $this->behavior(new Event(Event::PROCESSED), function ($behavior) {
            $this->halt(State::PROCESSING);
        });
        $this->behavior(new Event(Event::ACTION_INITIATED));
        $this->behavior(new Event(Event::ACTION_PERFORMED), function ($behavior) {
            $this->halt(State::PERFORMING_ACTION);
        });
        $this->behavior(new Event(Event::ACTION_FAILED), function ($behavior) {
            $this->halt(State::PERFORMING_ACTION);
        });

        // User Interaction
        $this->behavior(new State(State::DRAFT));
        $this->behavior(new State(State::DONE));
        $this->behavior(new State(State::NORMAL));
        $this->behavior(new State(State::READONLY));
        $this->behavior(new State(State::BUSY));
        $this->behavior(new State(State::IDLE));
        $this->behavior(new State(State::LOADING));
        $this->behavior(new State(State::SAVING));
        $this->behavior(new State(State::EDITING));
        $this->behavior(new State(State::VIEWING));
        $this->behavior(new State(State::PENDING));
        $this->behavior(new State(State::APPROVED));
        $this->behavior(new State(State::REJECTED));
        $this->behavior(new State(State::ARCHIVED));
        $this->behavior(new State(State::FULFILLED));
        $this->behavior(new State(State::RUNNING));
        $this->behavior(new State(State::CHANGING));

        // State changes
        $this->behavior(new State(State::STATE_CHANGING));

        // CRUD Operations
        $this->behavior(new State(State::CREATING));
        $this->behavior(new State(State::READING));
        $this->behavior(new State(State::UPDATING));
        $this->behavior(new State(State::DELETING));

        // Authentication and Authorization
        $this->behavior(new State(State::AUTHENTICATING));
        $this->behavior(new State(State::AUTHENTICATED));
        $this->behavior(new State(State::UNAUTHENTICATED));
        $this->behavior(new State(State::AUTHORIZATION_GRANTED));
        $this->behavior(new State(State::AUTHORIZATION_DENIED));
        $this->behavior(new State(State::SESSION_STARTING));
        $this->behavior(new State(State::SESSION_ENDING));

        // Network and Communication
        $this->behavior(new State(State::CONNECTING));
        $this->behavior(new State(State::CONNECTED));
        $this->behavior(new State(State::DISCONNECTING));
        $this->behavior(new State(State::DISCONNECTED));

        // Data State
        $this->behavior(new State(State::SYNCING), function ($behavior) {
            $this->halt(State::SYNCED);
        });
        $this->behavior(new State(State::SYNCED), function ($behavior) {
            $this->halt(State::SYNCING);
            $this->halt(State::OUT_OF_SYNC);
        });
        $this->behavior(new State(State::OUT_OF_SYNC));
        $this->behavior(new State(State::SENDING));
        $this->behavior(new State(State::RECEIVING));

        // Operational
        $this->behavior(new State(State::OPERATIONAL), function ($behavior) {
            $this->halt(State::NON_OPERATIONAL);
        });
        $this->behavior(new State(State::NON_OPERATIONAL), function ($behavior) {
            $this->halt(State::OPERATIONAL);
        });
        $this->behavior(new State(State::MAINTENANCE));
        $this->behavior(new State(State::DEGRADED));
        $this->behavior(new State(State::FAILURE));

        // User Interaction
        $this->behavior(new State(State::INTERACTING));
        $this->behavior(new State(State::NON_INTERACTIVE));

        // Custom application states
        $this->behavior(new State(State::CONFIGURING));
        $this->behavior(new State(State::INITIALIZING));
        $this->behavior(new State(State::FINALIZING));
        $this->behavior(new State(State::PROCESSING));
        $this->behavior(new State(State::STOPPED));
        $this->behavior(new State(State::WAITING_FOR_INPUT));
        $this->behavior(new State(State::PERFORMING_ACTION));
        $this->behavior(new State(State::ACTION_COMPLETED));
        $this->behavior(new State(State::ERROR_STATE));

        // Actions
        $this->behavior(new Action(Action::ACTIVATE));
        $this->behavior(new Action(Action::UPDATE));

        // CRUD Operations
        $this->behavior(new Action(Action::CREATE));
        $this->behavior(new Action(Action::READ));
        $this->behavior(new Action(Action::DELETE));
        $this->behavior(new Action(Action::SAVE));

        // User Interactions
        $this->behavior(new Action(Action::CLICK));
        $this->behavior(new Action(Action::HOVER));
        $this->behavior(new Action(Action::SCROLL));
        $this->behavior(new Action(Action::INPUT));

        // System and Application
        $this->behavior(new Action(Action::RUN));
        $this->behavior(new Action(Action::START));
        $this->behavior(new Action(Action::STOP));
        $this->behavior(new Action(Action::RESTART));
        $this->behavior(new Action(Action::PAUSE));
        $this->behavior(new Action(Action::RESUME));

        // Network and Communication
        $this->behavior(new Action(Action::CONNECT));
        $this->behavior(new Action(Action::DISCONNECT));
        $this->behavior(new Action(Action::SEND));
        $this->behavior(new Action(Action::RECEIVE));
        $this->behavior(new Action(Action::SYNC));

        // Authentication
        $this->behavior(new Action(Action::LOGIN));
        $this->behavior(new Action(Action::LOGOUT));
        $this->behavior(new Action(Action::AUTHENTICATE));
        $this->behavior(new Action(Action::AUTHORIZE));

        // Error handling
        $this->behavior(new Action(Action::THROW_ERROR));
        $this->behavior(new Action(Action::CATCH_ERROR));
        $this->behavior(new Action(Action::HANDLE_EXCEPTION));

        // Data manipulation and validation
        $this->behavior(new Action(Action::VALIDATE));
        $this->behavior(new Action(Action::FILTER));
        $this->behavior(new Action(Action::TRANSFORM));

        // Application specific actions
        $this->behavior(new Action(Action::PROCESS));
        $this->behavior(new Action(Action::REFRESH));
        $this->behavior(new Action(Action::LOAD_MORE));
    }
}
