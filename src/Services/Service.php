<?php

namespace BlueFission\Services;

use ReflectionClass;
use BlueFission\Val;
use BlueFission\Str;
use BlueFission\Obj;
use BlueFission\Behavioral\Traceable;
use BlueFission\Arr;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\Behaviors\Behavior;

/**
 * Class Service
 *
 * @package BlueFission\Services
 */
class Service extends Obj
{
    use Traceable;
    /**
     * @var array $registrations
     */
    protected $_registrations;

    /**
     * @var array $routes
     */
    protected $_routes;

    /**
     * @var object $parent
     */
    protected $_parent;

    /**
     * @var string $response
     */
    protected $_response;

    /**
     * @var int $LOCAL_LEVEL
     */
    public const LOCAL_LEVEL = 1;

    /**
     * @var int $SCOPE_LEVEL
     */
    public const SCOPE_LEVEL = 2;

    /**
     * @var array $data
     */
    protected Arr|array $_data = [
        'name' => '',
        'arguments' => '',
        'instance' => '',
        'type' => '',
        'scope' => '',
    ];

    /**
     * Service constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->observeTraceBehaviors();
        $this->_registrations = [];
        $this->scope = $this;
    }

    /**
     * Returns instance of service
     *
     * @return mixed
     */
    public function instance()
    {
        if (isset($this->instance) && $this->instance instanceof $this->type) {
            $service = $this->instance;
        } else {
            $reflection_class = new ReflectionClass($this->type);
            $args = Arr::toArray($this->arguments);
            $this->instance = $reflection_class->getConstructor() ? $reflection_class->newInstanceArgs($args) : $reflection_class->newInstanceWithoutConstructor();

            foreach ($this->_registrations as $name => $registrations) {
                usort($registrations, function ($a, $b) {
                    if ($a['priority'] == $b['priority']) {
                        return 0;
                    }
                    return ($a['priority'] < $b['priority']) ? -1 : 1;
                });
                foreach ($registrations as $registration) {
                    $this->apply($registration);
                }
            }
        }
        $this->traceChild($this->instance);
        $parentTrace = $this->traceActive() ?? $this->traceParent();
        if (method_exists($this->instance, 'traceParent') && $parentTrace instanceof \BlueFission\Behavioral\Record) {
            $this->instance->traceParent($parentTrace);
        }
        return $this->instance;
    }

    /**
     * Returns name of service
     *
     * @return string
     */
    public function name()
    {
        return $this->name;
    }

    /**
     * Method to get or set the parent of the current object.
     *
     * @param object|null $object  The parent object.
     *
     * @return object  The parent object.
     */
    public function parent($object = null)
    {
        if (Val::isNotNull($object)) {
            $this->_parent = $object;
            if (method_exists($object, 'traceActive') && ($parentTrace = $object->traceActive()) instanceof \BlueFission\BlueFission\Behavioral\Record) {
                $this->traceParent($parentTrace);
            }
        }

        return $this->_parent;
    }

    /**
     * Method to broadcast a behavior from the current object.
     *
     * @param object $behavior  The behavior object.
     */
    public function broadcast($behavior)
    {
        if ($behavior instanceof Behavior) {
            $behavior->target = $this;
        }

        $this->dispatch($behavior);
    }

    /**
     * Method to boost a behavior from the current object.
     *
     * @param object $behavior  The behavior object.
     */
    public function boost($behavior)
    {
        $parent = $this->parent();

        if (!$parent) {
            $this->broadcast($behavior);
        } elseif ($parent instanceof Application) {
            $parent->boost($behavior);
        } elseif ($parent instanceof Service) {
            $parent->boost($behavior);
        } elseif ($parent instanceof IDispatcher) {
            $parent->dispatch($behavior);
        }
    }

    /**
     * Method to send a message to the current object's instance.
     *
     * @param string $behavior  The behavior name.
     * @param mixed  $args      The arguments to pass to the behavior.
     */
    public function message($behavior, $args = null, $callback = null)
    {
        $trace = $this->beginTrace('service.message', [
            'service' => $this->name(),
            'behavior' => is_object($behavior) && method_exists($behavior, 'name') ? $behavior->name() : $behavior,
            'argument_type' => get_debug_type($args),
        ]);
        try {
            $result = $this->dispatchMessage($behavior, $args, $callback);
            $this->completeTrace($trace, ['response_type' => get_debug_type($this->_response)]);
            return $result;
        } catch (\Throwable $exception) {
            $this->completeTrace($trace, null, [], $exception);
            throw $exception;
        }
    }

    protected function dispatchMessage($behavior, $args = null, $callback = null)
    {
        $instance = $this->instance();
        $this->traceChild($instance);
        if (method_exists($instance, 'traceParent') && ($parentTrace = $this->traceActive()) instanceof \BlueFission\BlueFission\Behavioral\Record) {
            $instance->traceParent($parentTrace);
        }

        $instanceTrace = method_exists($instance, 'beginTrace')
            ? $instance->beginTrace('service.instance.message', [
                'behavior' => is_object($behavior) && method_exists($behavior, 'name') ? $behavior->name() : $behavior,
            ])
            : null;

        try {
            if ($instance instanceof IDispatcher && is_callable([$instance, 'behavior'])) {
                $instance->dispatch($behavior, $args);
                if ($callback && is_callable($callback)) {
                    $this->_response = call_user_func_array($callback, $args);
                }
            } else {
                $this->_response = $this->call($callback ?? $behavior, $args);
            }

            if ($instanceTrace instanceof \BlueFission\BlueFission\Behavioral\Record) {
                $instance->completeTrace($instanceTrace, ['response_type' => get_debug_type($this->_response)]);
            }
        } catch (\Throwable $exception) {
            if ($instanceTrace instanceof \BlueFission\BlueFission\Behavioral\Record) {
                $instance->completeTrace($instanceTrace, null, [], $exception);
            }
            throw $exception;
        }
    }

    /**
     * Method to call a function on the current object's instance.
     *
     * @param string $call  The function name to call.
     * @param mixed  $args  The arguments to pass to the function.
     *
     * @return mixed  The return value of the function.
     */
    public function call($call, $args = [])
    {
        $trace = $this->beginTrace('service.call', [
            'service' => $this->name(),
            'call' => is_string($call) ? $call : get_debug_type($call),
            'argument_count' => is_countable($args) ? count($args) : null,
        ]);
        try {
            $result = $this->invokeCall($call, $args);
            $this->completeTrace($trace, ['response_type' => get_debug_type($result)]);
            return $result;
        } catch (\Throwable $exception) {
            $this->completeTrace($trace, null, [], $exception);
            throw $exception;
        }
    }

    protected function invokeCall($call, $args = [])
    {
        $instance = $this->instance();
        $this->traceChild($instance);
        if (method_exists($instance, 'traceParent') && ($parentTrace = $this->traceActive()) instanceof \BlueFission\BlueFission\Behavioral\Record) {
            $instance->traceParent($parentTrace);
        }

        $instanceTrace = method_exists($instance, 'beginTrace')
            ? $instance->beginTrace('service.instance.call', [
                'call' => is_string($call) ? $call : get_debug_type($call),
                'argument_count' => is_countable($args) ? count($args) : null,
            ])
            : null;

        try {
            if (is_callable([$instance, $call])) {
                $arguments = new Arr($args);
                $result = call_user_func_array([$instance, $call], $arguments());
            } else {
                $result = null;
            }

            if ($instanceTrace instanceof \BlueFission\BlueFission\Behavioral\Record) {
                $instance->completeTrace($instanceTrace, ['response_type' => get_debug_type($result)]);
            }
            return $result;
        } catch (\Throwable $exception) {
            if ($instanceTrace instanceof \BlueFission\Behavioral\Record) {
                $instance->completeTrace($instanceTrace, null, [], $exception);
            }
            throw $exception;
        }
    }

    /**
     * Method to register a handler for the current object.
     *
     * @param string $name      The name of the handler.
     * @param object $handler   The handler object.
     * @param int    $level     The level at which to apply the handler (LOCAL_LEVEL or SCOPE_LEVEL).
     * @param int    $priority  The priority of the handler.
     */
    public function register($name, $handler, $level = self::LOCAL_LEVEL, $priority = 0)
    {
        $registration = ['handler' => $handler, 'level' => $level, 'priority' => $priority];
        $this->_registrations[$name][] = $registration;

        if (isset($this->instance) && $this->instance instanceof $this->type) {
            $this->apply($registration);
        }
    }

    /**
     * Prepare the callback by binding it to the appropriate scope.
     *
     * @param mixed $callback The callback to be prepared
     *
     * @return mixed The prepared callback
     */
    private function prepareCallback($callback)
    {
        if (is_object($callback)) {
            $callback = $callback->bindTo($this->scope, $this->instance);
        } elseif (Str::is($callback)) {
            $callbackName = Str::make($callback);
            $callback = $callbackName->contains('::')
                ? $callbackName->split('::')->val()
                : [$this->instance, $callbackName->val()];
        }

        if (Arr::is($callback) && Arr::size($callback) == 2) {
            $callbackParts = Arr::make($callback);

            if (Str::is($callbackParts[0]) && $this->instance instanceof $callbackParts[0]) {
                $callbackParts[0] = $this->instance;
            }

            $callback = $callbackParts->val();
        }

        return $callback;
    }

    /**
     * Apply the registration by calling the `behavior` method on the appropriate scope.
     *
     * @param array $registration An array containing the registration data
     */
    private function apply($registration)
    {
        $level = $registration['level'];
        $handler = $registration['handler'];
        $callback = $handler->callback();
        $this->scope = (is_object($this->scope)) ? $this->scope : $this->instance;

        $callback = $this->prepareCallback($callback);

        if ($level == self::SCOPE_LEVEL && $this->scope instanceof IDispatcher && is_callable([ $this->scope, 'behavior' ])) {
            if ($this->instance instanceof IDispatcher && is_callable(array( $this->instance, 'behavior'))) {
                $this->instance->behavior($handler->name(), $callback);
                $this->echo($this->instance, $handler->name());
            } else {
                $this->scope->behavior($handler->name(), $callback);
            }

            $this->scope->behavior($handler->name(), $this->message);
        } elseif ($level == self::LOCAL_LEVEL && $this->instance instanceof IDispatcher && is_callable([ $this->instance, 'behavior' ])) {
            $this->instance->behavior($handler->name(), $callback);
            $this->instance->behavior($handler->name(), $this->message);
            $this->instance->behavior($handler->name(), $this->broadcast);
        } else {
            $this->behavior($handler->name(), $callback);
        }
    }

    public function response(): ?string
    {
        return $this->_response;
    }
    // public function dispatch( $behavior, $args = null ) {
    // 	// echo "{$behavior}\n";
    // 	if ( $behavior instanceof Behavior && $behavior->target == $this->instance ) {
    // 		$behavior->target = $this;
    // 	}
    // 	parent::dispatch($behavior, $args);
    // }
}
