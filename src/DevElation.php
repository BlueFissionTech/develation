<?php

namespace BlueFission;

// This class, which will be embedded in every IVal and IObj class, including those that use Behaves, Configurable, or Programmable or implement their interfaces
// Will be sent every fired event and hold configuration setting overrides for most IConfigurable objects. Because it can be hard to run code or test with
// Global state object, especially those that prevail over the project as much as this one, it is turned off by default and must be activated before it does
// any work. It can also be memory intensive in large projects where the developer might prefer a custom solution to those problems. It will also have the ability
// to register hooks, actions, and filters throughout the code. for instance, there might be a hook to filter all outgoing data with a prefix or as a JSON object.
// That would be done through `DevElation::filter('filter_name', $filterFunction, $priority);` where filter names are mostly all dynamic but predictable.
// Imagine that, for instance, adding `$output = DevElation::apply('filter_name', $input);` applies the filter 'filter_name', but
// `$output = DevElation::apply(null, $input);` instead, because the name is null, would automatically generate a filter name based on the class and method, so
// `Builder::makeItem();` would have a filter name of 'builder.make_item'. Actions would work the same way, which won't produce an output, just trigger some action through
// `DevElation::do('action_name', $input);` and `DevElation::action('action_name', function( $input ) {}, $priority);`. There would also be the ability to subscribe to
// events through this class. For example, from the originating class `DevElation::listen($eventOrBehavior);` and in the target class
// `DevElation::subscribe($this, $eventOrBehavior);` now registers that item as a listener of that event through `Dispatches::trigger($eventName, $args);`

class DevElation
{
    private static $_isActive = false;
    private static $_config = [];
    private static $_filters = [];
    private static $_actions = [];
    private static $_listeners = [];

    public static function up()
    {
        // Activate the class
        self::$_isActive = true;
    }

    public static function down()
    {
        // Deactivate the class
        self::$_isActive = false;
    }


    public static function config($key = null, $value = null)
    {
        if (func_num_args() == 0) {
            $key = self::getCallerClassName();
        }

        if ($value === null) {
            return self::$_config[$key] ?? null;
        } else {
            self::$_config[$key] = $value;
            return $value;
        }
    }

    public static function filter($name, callable $function, $priority = 10)
    {
        if (!isset(self::$_filters[$name])) {
            self::$_filters[$name] = [];
        }
        self::$_filters[$name][$priority][] = $function;
        ksort(self::$_filters[$name]); // Sort by priority
    }

    /**
     * Applies all registered filters to the given value.
     *
     * @param string|null $name Filter name. If null, auto-generated.
     * @param mixed $value The value to filter.
     * @return mixed
     */
    public static function apply($name = null, $value = null)
    {
        // Inactive hooks must be true no-ops. In particular, do not build a
        // backtrace merely to discover that no hook will run.
        if (!self::$_isActive) {
            return $value;
        }

        $requestedName = $name;
        $name = self::generateHookName($name);

        // Run the caller-scoped hook first, then the literal hook as a
        // global fallback (for example, "_in" and "_out").
        $hookNames = [$name];
        if (is_string($requestedName) && str_starts_with($requestedName, '_') && $requestedName !== $name) {
            $hookNames[] = $requestedName;
        }

        foreach ($hookNames as $hookName) {
            foreach (self::$_filters[$hookName] ?? [] as $filters) {
                foreach ($filters as $filter) {
                    $value = $filter($value);
                }
            }
        }

        return $value;
    }

    public static function action($name, callable $function, $priority = 10)
    {
        if (!isset(self::$_actions[$name])) {
            self::$_actions[$name] = [];
        }
        self::$_actions[$name][$priority][] = $function;
        ksort(self::$_actions[$name]); // Sort by priority
    }

    public static function do($name = null, $args = [])
    {
        // Match apply(): disabled global hooks perform no lookup or allocation.
        if (!self::$_isActive) {
            return;
        }

        $requestedName = $name;
        $name = self::generateHookName($name);

        $hookNames = [$name];
        if (is_string($requestedName) && str_starts_with($requestedName, '_') && $requestedName !== $name) {
            $hookNames[] = $requestedName;
        }

        foreach ($hookNames as $hookName) {
            foreach (self::$_actions[$hookName] ?? [] as $actions) {
                foreach ($actions as $action) {
                    call_user_func_array($action, $args);
                }
            }
        }
    }

    public static function listen($eventOrBehavior)
    {
        if (!isset(self::$_listeners[$eventOrBehavior])) {
            self::$_listeners[$eventOrBehavior] = [];
        }
    }

    public static function subscribe($subscriber, $eventOrBehavior)
    {
        if (isset(self::$_listeners[$eventOrBehavior]) && !in_array($subscriber, self::$_listeners[$eventOrBehavior])) {
            self::$_listeners[$eventOrBehavior][] = $subscriber;
        }
    }

    public static function trigger($eventName, $args = [])
    {
        if (!self::$_isActive || !isset(self::$_listeners[$eventName])) {
            return;
        }
        foreach (self::$_listeners[$eventName] as $listener) {
            // Assuming $listener is callable or has a method to handle the event
            call_user_func_array($listener, $args);
        }
    }

    private static function generateHookName($name)
    {
        // If a name is provided and doesn't start with an underscore, use it directly
        if ($name && !str_starts_with($name, '_')) {
            return $name;
        }

        // If it starts with an underscore, then append it to the end of the generated name path without the underscore
        if ( $name ) {
            $name = '.' . substr($name, 1);
        }

        $backtrace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3);
        $caller = $backtrace[2] ?? null;

        if (isset($caller['class'], $caller['function'])) {
            $class = str_replace(__NAMESPACE__ . '\\', '', $caller['class']);
            return strtolower($class . '.' . $caller['function'] . $name);
        }

        if (isset($caller['function'])) {
            return strtolower($caller['function'] . $name);
        }

        return 'global' . ($name !== '' ? $name : '.hook');
    }
}
