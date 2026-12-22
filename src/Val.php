<?php

namespace BlueFission;

use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Dispatches;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Collections\Collection;
use BlueFission\DevElation as Dev;
use Exception;

/**
 * The Val class is meant to be inherited.
 */
class Val implements IVal, IDispatcher {
	use Dispatches {
        Dispatches::__construct as private __tConstruct;
    }

	/**
	 * @var mixed $_data
	 */
	protected $_data;

	/**
	 * @var $_constraints
	 */
	protected $_constraints = [];

	/**
	 * Capture the value of the var at a specific time
	 * @var null
	 */
	protected $_snapshot = null;

	/**
	 * Queue of captured snapshots.
	 *
	 * @var array<int, mixed>
	 */
	protected array $_snapshots = [];

	/**
	 * Maximum number of snapshots retained.
	 *
	 * @var int
	 */
	protected int $_snapshotLimit = 1;

	/**
	 * Temporary condition used by then()/otherwise().
	 *
	 * @var bool
	 */
	protected bool $_temporaryCondition = false;

	/**
	 * Whether a temporary condition is currently set.
	 *
	 * @var bool
	 */
	protected bool $_hasTemporaryCondition = false;

	/**
	 * Most recently consumed condition, retained for otherwise().
	 *
	 * @var bool|null
	 */
	protected ?bool $_lastCondition = null;

	/**
	 * @var string $_forceType
	 */
	protected $_forceType = false;

	/**
	 * @var string $type
	 */
	protected $_type = DataTypes::GENERIC;

	private static $_instances = null;

	private static $_last = null;

	private static array $_slots = [];

	/**
	 * @var string PRIVATE_PREFIX
	 */
	const PRIVATE_PREFIX = '_';

	/**
	 * Constructor to initialize value of the class
	 *
	 * @param mixed $value
	 */
	public function __construct( $value = null, bool $takeSnapshot = true, bool $cast = false ) {
		$this->initializeDispatches();

		if ( $value instanceof IVal ) {
			$value = $value->val();
		}

		$this->_data = $value;
		if ( $this->_type && $this->_forceType || $cast ) {
			settype($this->_data, $this->_type->value);
		}

		if ( $takeSnapshot ) {
			$this->snapshot();
		}

		$this->trigger(Event::LOAD);
	}

	/**
	 * Check the value against one or more validator names or callables.
	 *
	 * Accepts internal helper names, public method names, global function names,
	 * or arbitrary callables. Evaluation stops on the first failing validator.
	 *
	 * @param mixed $functions
	 * @return bool
	 */
	public function _check($functions = null): bool
	{
		$functions = is_array($functions) && !is_callable($functions) ? $functions : [$functions];

		$valid = false;

		foreach ($functions as $function) {
			if ( is_string($function) && method_exists($this, $function) ) {
				$valid = $this->$function();
			} elseif ( is_string($function) && method_exists($this, '_'.$function) ) {
				$valid = $this->{'_'.$function}();
			} elseif ( is_string($function) && function_exists($function) ) {
				$valid = $function($this->_data);
			} elseif ( is_callable($function) ) {
				$valid = call_user_func($function, $this->_data);
			} else {
				$valid = false;
			}

			if ( !$valid ) {
				break;
			}
		}

		return $valid;
	}

	/**
	 * Convert the value to the type of the var
	 *
	 * @return IVal
	 */
	public function cast(): IVal
	{
		try {
			if ( $this->_type && DataTypes::GENERIC !== $this->_type ) {
				settype($this->_data, $this->_type->value);
				$this->trigger(Event::CHANGE);
			}
		} catch (Exception $e) {
			$this->trigger(Event::ERROR);
			error_log("Can't cast value to type '{$this->_type->value}'");
		}

		return $this;
	}

	/**
	 * Get the datatype name of the object
	 * @return string
	 */
	public function getType(): string
	{
		$type = $this->_type->value;
		$type = Dev::apply(null, $type);

		return $type;
	}

	/**
	 * Make, create a new instance of this class
	 * @param  mixed $value The value to set as the data member
	 * @return IVal        a new instance of the class
	 */
	public static function make($value = null): IVal
	{
		$value = Dev::apply('_in', $value);

		$class = get_called_class();
		$object = new $class();

		$object = ValFactory::make($object->getType(), $value);

		$object = Dev::apply('_out', $object);

		return $object;
	}

	/**
	 * Create a new instance of the class
	 * @param  mixed $value The value to set as the data member
	 * @return IVal        a new instance of the class
	 */
	public static function grab(): mixed
	{
		$value = self::$_last;

		return $value;
	}

	/**
	 * Use the last instance of the class
	 * @return IVal
	 */
	public static function use(): IVal
	{
		$value = self::grab();

		return static::make($value);
	}

	/**
	 * Slot a function and bind it into the object
	 * @param string $name The name of the slot
	 * @param callable $callable The function to be slotted
	 * @return IVal returns the object
	 */
	public static function slot(string $name, callable $callable): IVal
	{
		$class = get_called_class();
		self::$_slots[$class][$name] = \Closure::fromCallable($callable);

		return new $class();
	}

	/**
	 * Tag the object with a group to be tracked by the object class
	 * @param string $group The group to tag the object with
	 * @return IVal
	 */
	public function tag($group = null): IVal
	{
		$tag = $this->getType();
		if ( $group ) {
			$tag = $group . '.' . $tag;
		}

		if ( !self::$_instances ) {
			self::$_instances = new Collection();
		}

		if ( !isset(self::$_instances[$tag]) ) {
			self::$_instances[$tag] = new Collection();
		}

		self::$_instances[$tag]->addDistinct($this);

		return $this;
	}

	/**
	 * Untag the object from the group
	 * @param string $group The group to untag the object from
	 * @return IVal
	 */
	public function untag($group = null): IVal
	{
		$tag = $this->getType();
		if ( $group ) {
			$tag = $group . '.' . $tag;
		}

		if ( !self::$_instances ) {
			self::$_instances = new Collection();
		}

		if ( isset(self::$_instances[$tag]) ) {
			$key = self::$_instances[$tag]->search($this);
			self::$_instances[$tag]->remove($key);
		}

		return $this;
	}

	/**
	 * Get the group of objects tagged with the specified group
	 * @param string $group The group to get the objects from=
	 * @return Collection
	 */
	public static function grp($group = null): Collection
	{
		$class = get_called_class();
		$object = new $class();

		$tag = $object->getType() ?? 'generic';
		unset($object);

		if ( $group ) {
			$tag = $group . '.' . $tag;
		}

		if ( !self::$_instances ) {
			self::$_instances = new Collection();
		}

		if ( !isset(self::$_instances[$tag]) ) {
			self::$_instances[$tag] = new Collection();
		}

		return self::$_instances[$tag];
	}

	///
	//Variable value functions
	///////
	
	/**
	 * checks if the value is set
	 *
	 * @return bool
	 */
	public function _is( ): bool
	{
		return isset($this->_data);
	}

	/**
	 * Check if the current value is scalar.
	 *
	 * @return bool
	 */
	public function _scalar(): bool
	{
		return is_scalar($this->_data);
	}
	
	/**
	 * Check if var is a valid instance of $_type
	 *
	 * @return bool
	 */
	public function _isValid( $value = null ): bool
	{
		$var = func_num_args() > 0 ? $value : $this->_data;
		if ( $this->_type ) {
			switch ($this->_type) {
				case DataTypes::GENERIC: // redundant catch for no type set
					return true;
					break;
				case DataTypes::STRING:
					return is_string($var);
					break;
				case DataTypes::NUMBER:
				case DataTypes::DOUBLE:
					// validates that value is numeric including zero
					return is_numeric($var);
					break;
				case DataTypes::INTEGER:
					return is_int($var);
					break;
				case DataTypes::FLOAT:
					return is_float($var);
					break;
				case DataTypes::BOOLEAN:
				case 'bool':
					return is_bool($var);
					break;
				case DataTypes::ARRAY:
					return is_array($var);
					break;
				case DataTypes::OBJECT:
					return is_object($var);
					break;
				case DataTypes::RESOURCE:
					return is_resource($var);
					break;
				case DataTypes::NULL:
					return is_null($var);
					break;
				case DataTypes::SCALAR:
					return is_scalar($var);
					break;
				case DataTypes::CALLABLE:
					return is_callable($var);
					break;
				case DataTypes::DATETIME:
					return $var instanceof \DateTimeInterface
						|| ((is_scalar($var) || $var instanceof \Stringable)
							&& strtotime((string)$var) !== false);
					break;
				default:
					return false;
					break;
			}
		}
		return true;
	}
	
	/**
	 * Ensure that a var is not null
	 *
	 * @return bool
	 */
	public function _isNotNull(): bool
	{
		return !$this->isNull();
	}

	/**
	 * Check if a var is null
	 *
	 * @return bool
	 */
	public function _isNull( ): bool
	{
		return is_null( $this->_data );
	}

	/**
	 * Check if a var doesn't have an empty value
	 *
	 * @return bool
	 */
	public function _isNotEmpty( ): bool
	{
		return !$this->isEmpty( );
	}

	/**
	 * Check if a var has an empty value
	 *
	 * @return bool
	 */
	public function _isEmpty( ): bool
	{
		return empty($this->_data) && !is_numeric( $this->_data );
	}

	/**
	 * Check if a var is falsy
	 *
	 * @return bool
	 */
	public function _isFalsy(): bool
	{
		return !$this->isTruthy();
	}

	/**
	 * Execute a callback function if the stored value is true
	 *
	 * @param callable $callback The callback function to execute
	 *
	 * @return IVal The instance of the Flag class
	 */
	public function then( $callback ) {
		$condition = $this->conditionForThen();

		if ( $condition ) {
			$callback( $this );
		}

		return $this;
	}

	/**
	 * Execute a callback function if the stored value is false
	 *
	 * @param callable $callback The callback function to execute
	 *
	 * @return IVal The instance of the Flag class
	 */
	public function otherwise( $callback ) {
		$condition = $this->conditionForOtherwise();

		if ( !$condition ) {
			$callback( $this );
		}

		return $this;
	}

	/**
	 * End a temporary if() chain without applying it to the stored value.
	 *
	 * @return IVal
	 */
	public function endif(): IVal
	{
		$this->_temporaryCondition = false;
		$this->_hasTemporaryCondition = false;
		$this->_lastCondition = null;

		return $this;
	}

	/**
	 * Set a temporary condition for then()/otherwise() chains.
	 *
	 * @param mixed $valueOrMethodName
	 * @param mixed|null $compValueOrOperator
	 * @param mixed|null $compValue
	 * @return IVal
	 */
	public function _if(mixed $valueOrMethodName, mixed $compValueOrOperator = null, mixed $compValue = null): IVal
	{
		$this->_temporaryCondition = $this->evaluateCondition($valueOrMethodName, $compValueOrOperator, $compValue, func_num_args());
		$this->_hasTemporaryCondition = true;
		$this->_lastCondition = null;

		return $this;
	}

	/**
	 * Combine the stored value with another value using AND semantics.
	 *
	 * Outside an if() chain this is native bitwise AND. Inside an if() chain it
	 * composes the temporary logical condition.
	 *
	 * @param mixed $value The boolean value to combine with the stored value
	 *
	 * @return IVal The instance of the Flag class
	 */
	public function and( $value ) {
		if ( $value instanceof IVal ) {
			$value = $value->val();
		}

		if ( $this->_hasTemporaryCondition ) {
			$this->setBooleanChainValue($this->booleanChainValue() && $value);
		} else {
			$this->_data = $this->_data & $value;
		}

		return $this;
	}

	/**
	 * Combine the stored value with another value using OR semantics.
	 *
	 * Outside an if() chain this is native bitwise OR. Inside an if() chain it
	 * composes the temporary logical condition.
	 *
	 * @param mixed $value The boolean value to combine with the stored value
	 *
	 * @return IVal The instance of the Flag class
	 */
	public function or( $value ) {
		if ( $value instanceof IVal ) {
			$value = $value->val();
		}

		if ( $this->_hasTemporaryCondition ) {
			$this->setBooleanChainValue($this->booleanChainValue() || $value);
		} else {
			$this->_data = $this->_data | $value;
		}

		return $this;
	}

	/**
	 * Negate the stored value.
	 *
	 * Outside an if() chain this is native bitwise NOT. Inside an if() chain it
	 * negates the temporary logical condition.
	 *
	 * @return IVal The instance of the Flag class
	 */
	public function not() {
		if ( $this->_hasTemporaryCondition ) {
			$this->setBooleanChainValue(!$this->booleanChainValue());
		} else {
			$this->_data = ~$this->_data;
		}

		return $this;
	}

	/**
	 * Combine the stored value with another value using XOR semantics.
	 *
	 * Outside an if() chain this is native bitwise XOR. Inside an if() chain it
	 * composes the temporary logical condition.
	 *
	 * @param mixed $value The boolean value to combine with the stored value
	 *
	 * @return IVal The instance of the Flag class
	 */
	public function xor( $value ) {
		if ( $value instanceof IVal ) {
			$value = $value->val();
		}

		if ( $this->_hasTemporaryCondition ) {
			$this->setBooleanChainValue($this->booleanChainValue() !== (bool)$value);
		} else {
			$this->_data = $this->_data ^ $value;
		}

		return $this;
	}

	/**
	 * Combine the stored value with another value using NOR semantics.
	 *
	 * Outside an if() chain this is native bitwise NOR. Inside an if() chain it
	 * composes the temporary logical condition.
	 *
	 * @param mixed $value The boolean value to combine with the stored value
	 *
	 * @return IVal The instance of the Flag class
	 */
	public function nor( $value ) {
		if ( $value instanceof IVal ) {
			$value = $value->val();
		}

		if ( $this->_hasTemporaryCondition ) {
			$this->setBooleanChainValue(!($this->booleanChainValue() || $value));
		} else {
			$this->_data = ~($this->_data | $value);
		}

		return $this;
	}

	/**
	 * Check if a var is truthy
	 *
	 * @return bool
	 */
	public function _isTruthy(): bool
	{
		return (bool)$this->_data;
	}

	/**
	 * Add a constraint to the value of the var
	 * 
	 * @param  callable $callable The function to be called on the valu
	 * @return IVal
	 */
	public function _constraint( $callable, $priority = 10 ): IVal
	{
		$this->_constraints[$priority] = $this->_constraints[$priority] ?? [];
		$this->_constraints[$priority][] = $callable;
		ksort($this->_constraints);
		
		return $this;
	}

	/**
	 * Set or return the value of the var
	 *
	 * @param mixed $value
	 *
	 * @return mixed The value of the data member `_data`
	 */
	public function val($value = null): mixed
	{
		if ( !is_null($value) ) {
			$value = Dev::apply('_in', $value);

    		if (!Val::isValid($value)) {
    			$this->trigger(Event::EXCEPTION);
    			throw new \Exception("Value is not a valid type '{$this->_type->value}'", 1);
    		}
    		$this->alter($value);

    		return $this;
		} else {
			// Always return a constrained value
			$value = $this->_data;
			foreach ($this->_constraints as $constraint) {
				foreach ($constraint as $callable) {
					call_user_func_array($callable, [&$value]);
				}
			}
		}

		$value = Dev::apply('_out', $value);

		return $value;
	}

	/**
	 * pass the value as a reference bound to $_data
	 *
	 * @param mixed $value
	 * @return IVal
	 */
	public function ref(&$value): IVal
	{
		$this->alter($value);

		$value = $this->_data;

		$this->_data = &$value;

		return $this;
	}

	/**
	 * Snapshot the value of the var.
	 *
	 * @param int|null $limit Maximum number of snapshots to retain.
	 * @return IVal
	 */
	public function snapshot(?int $limit = null): IVal
	{
		if ( !is_null($limit) ) {
			$this->_snapshotLimit = max(1, $limit);
		}

		$this->_snapshots[] = $this->_data;
		while (count($this->_snapshots) > $this->_snapshotLimit) {
			array_shift($this->_snapshots);
		}

		$this->_snapshot = $this->_data;

		return $this;
	}

	/**
	 * Return the most recent snapshot value.
	 *
	 * @return mixed
	 */
	public function recall(): mixed
	{
		return $this->_snapshot;
	}

	/**
	 * Clear the value of the snapshot
	 * 
	 */
	public function clearSnapshot(): IVal
	{
		$this->_snapshot = null;
		$this->_snapshots = [];

		return $this;
	}

	/**
	 * Reset the value of the var to the snapshot
	 *
	 * @return IVal
	 */
	public function reset(): IVal
	{
		$value = null;

		if (count($this->_snapshots) > 0) {
			$value = array_pop($this->_snapshots);
		}

		$this->_snapshot = count($this->_snapshots) > 0 ? $this->_snapshots[count($this->_snapshots) - 1] : null;
		$this->alter($value);

		return $this;
	}

	/**
	 * Get the change between the current value and the snapshot
	 *
	 * @return mixed
	 */
	public function delta()
	{
		return $this->_data - $this->_snapshot;
	}

	/**
	 * Clone the current value object.
	 *
	 * @return IVal
	 */
	public function copy(): IVal
	{
		return clone $this;
	}

	/**
	 * Assign a clone of this value object to the provided variable.
	 *
	 * @param mixed $newVar
	 * @return IVal
	 */
	public function as(&$newVar): IVal
	{
		$newVar = $this->copy();

		return $newVar;
	}

	/**
	 * Magic method to get the value of the var
	 *
	 * @param string $name
	 * @return mixed
	 */
	public function __get( $name ) {
		if ( 'value' === $name ) {
			return $this->val();
		}
	}

	/**
	 * Magic method to set the value of the var
	 *
	 * @param string $name
	 * @param mixed $value
	 * @return void
	 */
	public function __set( $name, $value ) {
		if ( 'value' === $name ) {
			$this->val($value);
		}
	}

	/**
	 * Set the local var to null
	 * 
	 * @return IVal
	 */
	public function clear(): IVal
	{
		$this->_data = null;
		$this->trigger([Event::CLEAR_DATA, Event::CHANGE]);

		return $this;
	}

	/**
	 * Alter the value of $_data
	 *
	 * @param mixed $value
	 * @return void
	 */
	protected function alter($value)
	{
		foreach ($this->_constraints as $constraint) {
			foreach ($constraint as $callable) {
				call_user_func_array($callable, [&$value]);
			}
		}
		// Comparing an object with a scalar can emit numeric conversion notices.
		// A type-boundary assignment is a change without coercing either value.
		if (is_object($this->_data) !== is_object($value) || $this->_data != $value) {
			$this->trigger(Event::CHANGE);
		}
		$this->_data = $value;
	}

	/**
	 * Magic method to call methods starting with _
	 *
	 * @param string $method
	 * @param array $args
	 * @return mixed
	 * @throws Exception
	 */
	public function __call( $method, $args )
	{
		if ( method_exists($this, self::PRIVATE_PREFIX.$method) ) {
			$output = call_user_func_array([$this, self::PRIVATE_PREFIX.$method], $args);

			$this->trigger(Event::ACTION_PERFORMED);
			
			return $output;
		} else {
			$slot = self::slotFor(get_class($this), $method);
			if ( $slot ) {
				$this->trigger(Event::ACTION_PERFORMED);
				$bound = $slot->bindTo($this, get_class($this));
				$output = call_user_func_array($bound, $args);

				return $output ?? $this;
			}

			// throw new Exception("Method {$method} not defined", 1);
			error_log("Method {$method} not defined in class " . get_class($this));
			$this->trigger([Event::ACTION_FAILED, Event::ERROR]);

			return null;
		}
	}

	/**
	 * Magic method to call object as a function to access value directly
	 * 
	 * @param mixed $value
	 * @return mixed
	 */
    public function __invoke($value = null) 
    {
    	if ( !is_null($value) ) {
			$this->val($value);
		}

		$clone = clone $this;
		
		return $clone->cast()->val();
    }

	/**
	* Magic method for calling non-existent methods as static methods.
	* If a method exists starting with '_', it will be called with the first argument as the value
	* @param string $method
	* @param array $args
	* @throws Exception
	* @return mixed
	*/
	public static function __callStatic( $method, $args )
	{
		$class = get_called_class();
		
		if ( method_exists($class, self::PRIVATE_PREFIX.$method) ) {
			$value = array_shift( $args );

			self::$_last = $value;

			try {
				$object = new $class( $value, false, false );
			} catch ( \Throwable $exception ) {
				if ( $method === 'is' ) {
					return false;
				}

				throw $exception;
			}
			$output = call_user_func_array([$object, self::PRIVATE_PREFIX.$method], $args);
			unset($object);
			if ($output instanceof IVal) {
				$output = $output->val();
			}
			return $output;
		}

		$slot = self::slotFor($class, $method);
		if ( $slot ) {
			$value = array_shift($args);

			self::$_last = $value;

			$object = new $class($value, false, false);
			$bound = $slot->bindTo($object, $class);
			$output = call_user_func_array($bound, $args);
			if ( $output instanceof IVal ) {
				return $output->val();
			}

			return $output ?? $object->val();
		}

		// throw new Exception("Method {$method} not defined", 1);
		error_log("Method {$method} not defined in class " . get_called_class());
		return false;
	}

	/**
	 * Resolve a registered slot for a class, including inherited slots.
	 *
	 * @param string $class
	 * @param string $method
	 * @return \Closure|null
	 */
	protected static function slotFor(string $class, string $method): ?\Closure
	{
		$classes = array_merge([$class], class_parents($class) ?: []);

		foreach ($classes as $candidate) {
			if ( isset(self::$_slots[$candidate][$method]) ) {
				return self::$_slots[$candidate][$method];
			}
		}

		return null;
	}

	/**
	 * Resolve the condition consumed by then().
	 *
	 * @return bool
	 */
	protected function conditionForThen(): bool
	{
		if ( $this->_hasTemporaryCondition ) {
			$condition = $this->_temporaryCondition;
			$this->_lastCondition = $condition;
			$this->_hasTemporaryCondition = false;

			return $condition;
		}

		return (bool)$this->_data;
	}

	/**
	 * Resolve the condition consumed by otherwise().
	 *
	 * @return bool
	 */
	protected function conditionForOtherwise(): bool
	{
		if ( !is_null($this->_lastCondition) ) {
			$condition = $this->_lastCondition;
			$this->_lastCondition = null;

			return $condition;
		}

		if ( $this->_hasTemporaryCondition ) {
			$condition = $this->_temporaryCondition;
			$this->_hasTemporaryCondition = false;

			return $condition;
		}

		return (bool)$this->_data;
	}

	/**
	 * Resolve the boolean value currently targeted by boolean chain helpers.
	 *
	 * @return bool
	 */
	protected function booleanChainValue(): bool
	{
		if ( $this->_hasTemporaryCondition ) {
			return $this->_temporaryCondition;
		}

		return (bool)$this->_data;
	}

	/**
	 * Set the boolean value currently targeted by boolean chain helpers.
	 *
	 * @param mixed $value
	 * @return void
	 */
	protected function setBooleanChainValue(mixed $value): void
	{
		if ( $this->_hasTemporaryCondition ) {
			$this->_temporaryCondition = (bool)$value;
			return;
		}

		$this->_data = (bool)$value;
	}

	/**
	 * Evaluate an if() condition.
	 *
	 * @param mixed $valueOrMethodName
	 * @param mixed|null $compValueOrOperator
	 * @param mixed|null $compValue
	 * @param int $argCount
	 * @return bool
	 */
	protected function evaluateCondition(mixed $valueOrMethodName, mixed $compValueOrOperator, mixed $compValue, int $argCount): bool
	{
		if ( $argCount === 1 ) {
			return $this->compareValues($this->_data, '=', $valueOrMethodName);
		}

		$left = $this->conditionSubject($valueOrMethodName);

		if ( $argCount === 2 ) {
			return $this->compareValues($left, '=', $compValueOrOperator);
		}

		return $this->compareValues($left, (string)$compValueOrOperator, $compValue);
	}

	/**
	 * Resolve a conditional subject from a method/helper name or literal value.
	 *
	 * @param mixed $value
	 * @return mixed
	 */
	protected function conditionSubject(mixed $value): mixed
	{
		if ( is_string($value) ) {
			if ( method_exists($this, $value) ) {
				$value = $this->{$value}();
			} elseif ( method_exists($this, self::PRIVATE_PREFIX.$value) ) {
				$value = $this->{self::PRIVATE_PREFIX.$value}();
			}
		}

		return $value instanceof IVal ? $value->val() : $value;
	}

	/**
	 * Compare two values with a supported operator.
	 *
	 * @param mixed $left
	 * @param string $operator
	 * @param mixed $right
	 * @return bool
	 */
	protected function compareValues(mixed $left, string $operator, mixed $right): bool
	{
		if ( $left instanceof IVal ) {
			$left = $left->val();
		}
		if ( $right instanceof IVal ) {
			$right = $right->val();
		}

		return match ($operator) {
			'=', '==', 'eq' => $left == $right,
			'===', 'is' => $left === $right,
			'!=', '<>', 'neq' => $left != $right,
			'!==', 'not' => $left !== $right,
			'>', 'gt' => $left > $right,
			'>=', 'gteq' => $left >= $right,
			'<', 'lt' => $left < $right,
			'<=', 'gteq' => $left <= $right,
			default => false,
		};
	}

	public function __destroy()
	{
		$this->dispatch(new Event(Event::UNLOAD));
	}
}
