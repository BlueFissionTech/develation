<?php
namespace BlueFission\Behavioral;

use \RuntimeException;
use \BadMethodCallException;
use \LogicException;
use BlueFission\IObj;
use BlueFission\Val;
use BlueFission\Str;
use BlueFission\Arr;
use BlueFission\Func;
use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\Behaviors\Meta;

/**
 * Trait Programmable
 * 
 * Extends the Configurable class and provides additional methods for handling programmatic behaviors.
 */
trait Programmable
{
	use Configurable {
        Configurable::field as private configField;
    }

	/**
	 * An array of tasks that can be performed by the object.
	 * 
	 * @var array $_tasks
	 */
	protected $_tasks;

	/**
     * Whether programmable capabilities have been initialized.
     */
    protected bool $_programmableInitialized = false;

    /**
     * Initialize task storage after behavioral state is available.
     */
    public function initializeProgrammable(): static
    {
        if ($this->_programmableInitialized) {
            return $this;
        }

        if (!isset($this->_behavesInitialized) || !$this->_behavesInitialized) {
            throw new \LogicException(
                'Programmable requires initializeBehaves() before initializeProgrammable().'
            );
        }

        // Prepare task storage before Configurable emits its initialization
        // event so observers never see a partially initialized capability.
        $this->_tasks = new Arr();
        $this->initializeConfigurable();
        $this->_programmableInitialized = true;

        $this->perform(Event::INITIALIZED, new Meta(
            when: Event::INITIALIZED,
            info: 'Programmable capability initialized.',
            data: [
                'capability' => 'programmable',
                'stage' => 'initialized',
                'operation' => 'initialize',
            ],
            src: $this
        ));

        return $this;
    }

    public function __call($name, $args)
    {
        if (in_array(strtolower($name), ['__construct', '__destruct'], true)) {
            throw new BadMethodCallException(
                sprintf('Cannot dynamically invoke lifecycle method %s.', $name)
            );
        }

        if (!$this->_programmableInitialized || !isset($this->_tasks)) {
            throw new LogicException(
                'Programmable must be initialized before dynamic methods can be invoked.'
            );
        }

        if (method_exists($this, $name)) {
            if (!(new \ReflectionMethod($this, $name))->isPublic()) {
                throw new BadMethodCallException(
                    sprintf('Cannot dynamically invoke non-public method %s.', $name)
                );
            }

            return call_user_func_array([$this, $name], $args);
        }

		if (Val::is($this->_tasks[$name]) && is_callable($this->_tasks[$name]))
		{
			$result = call_user_func_array($this->_tasks[$name], $args);
			$this->perform('On'.$name);
			return $result;
		}
		
		throw new RuntimeException("Method {$name} does not exist");
	}

	/**
	 * Adds a behavior to the object.
	 * 
	 * If the passed `$behavior` is a string, it will be converted to a `Behavior` object. The behavior is then added to the parent class.
	 * 
	 * @param mixed $behavior The behavior to be added. Can be either a string or a `Behavior` object.
	 * @param callable $callback A function to be executed when the behavior is triggered.
	 */
	public function behavior( $behavior, $callback = null ): IDispatcher
	{
		if ( Str::is($behavior) && Val::isNotEmpty($behavior) ) {
			if ( Str::pos ( $behavior, 'Do') === 0 ) {
				$behavior = new Action($behavior);
			} elseif ( Str::pos ( $behavior, 'Is') === 0 ) {
				$behavior = new State($behavior);
			} elseif ( Str::pos ( $behavior, 'On') === 0 ) {
				$behavior = new Event($behavior);
			} else {
				$behavior = new Behavior($behavior);
			}
		}

		parent::behavior($behavior, $callback);

		return $this;
	}

	/**
	 * Learn a new task
	 * 
	 * @param string $task The name of the task to be learned
	 * @param callable $function The implementation of the task
	 * @param string $behavior The behavior to be applied on the task (optional)
	 * 
	 * @return bool True if the task was learned successfully, False otherwise
	 */
	public function learn($task, $function, $behavior = null ): IDispatcher
	{
        $this->assertProgrammableInitialized();
		if ( is_callable($function)
			&& !$this->_tasks->hasKey($task)
			&& $this->is( State::DRAFT ) )
		{
			$function = ($function instanceof Func)
				? $function
				: new Func($function);

			$this->_tasks[$task] = $function->bind($this, $this);

			if ($behavior)
			{
				$this->behavior($behavior, $this->_tasks[$task]);
			}

			$this->behavior( 'On'.$task );
			$this->perform( Event::CHANGE );
		}

		return $this;
	}

	/**
	 * Forget a learned task
	 * 
	 * @param string $task The name of the task to forget
	 */
	public function forget($task): IDispatcher
	{
        $this->assertProgrammableInitialized();
		if ( $this->is( State::DRAFT ) && Val::is( $this->_tasks[$task] ) ) {
			unset( $this->_tasks[$task] );
			$this->perform( Event::CHANGE );
		}

		return $this;
	}


    /**
     * Ensure task operations are only used after explicit capability setup.
     */
    protected function assertProgrammableInitialized(): void
    {
        if (!$this->_programmableInitialized || !isset($this->_tasks)) {
            throw new LogicException(
                'Programmable must be initialized before task operations can be performed.'
            );
        }
    }

	/**
	 * Set a new field and learn a task with the same name if the value is callable.
	 *
	 * @param string $field The name of the field to set.
	 * @param mixed $value The field value or callable task implementation.
	 */
	public function __set($field, $value): void
	{
        $this->assertProgrammableInitialized();
		if (!$this instanceof IObj) {
            throw new \LogicException(
            	sprintf(
                    '%s must implement %s to use %s',
                    get_class($this),
                    IObj::class,
                    __TRAIT__
                )
            );
        }
		
		if (is_callable($value)) {
			$this->learn($field, $value);
		} else {
			$this->configField($field, $value);
		}
	}
}