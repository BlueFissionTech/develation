<?php

namespace BlueFission\Behavioral;

use BlueFission\Val;
use BlueFission\Arr;
use BlueFission\Str;
use BlueFission\IObj;
use BlueFission\Obj;
use BlueFission\Behavioral\Behaviors\Behavior;
use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\State;
use BlueFission\Behavioral\Behaviors\Action;
use BlueFission\Behavioral\Behaviors\Meta;

/**
 * Trait Configurable
 *
 * @package BlueFission\Behavioral
 *
 * The Configurable trait is an implementation of the IConfigurable interface,
 * extending the functionality of the Scheme trait. It is used to define the
 * configuration of an object, as well as its current status.
 *
 * To be paired with IConfigurable interface.
 */
trait Configurable
{
    /**
     * @var array $_config The active configuration for the object.
     */
    protected $_config;

    /**
     * @var array $_status The current status of the object.
     */
    protected $_status;

    /**
     * Whether configuration capability initialization has completed.
     */
    protected bool $_configurableInitialized = false;

    /**
     * Initialize configuration state after the host object's constructor.
     *
     * The consuming class owns construction and must provide the behavioral
     * methods used by this capability.
     */
    public function initializeConfigurable($config = null): static
    {
        if (!Val::is($this->_config)) {
            $this->_config = [];
        }

        if ( !isset($this->_defaults)) {
            $this->_defaults = $this->_config;
        }

        if (!Val::is($this->_status)) {
            $this->_status = [];
        }

        $this->config($config);

        // Initialization establishes the configuration capability; it does not
        // end the object's draft phase. The host controls when the object is
        // ready to enter NORMAL, and callers may still add draft fields/config.
        if (!$this->_configurableInitialized) {
            $this->_configurableInitialized = true;
            $this->perform(Event::INITIALIZED, new Meta(
                when: Event::INITIALIZED,
                info: 'Configuration capability initialized.',
                data: [
                    'capability' => 'configurable',
                    'stage' => 'initialized',
                    'operation' => 'initialize',
                ],
                src: $this
            ));
        }

        return $this;
    }

    /**
     * Gets or sets the configuration of the object.
     *
     * @param string|array|null $config The key for the configuration item to be retrieved,
     * or an array of key-value pairs to set the configuration.
     * @param mixed|null $value The value to be set for the configuration item.
     *
     * @return mixed Returns the configuration array if $config is not provided,
     * returns the value of the specified configuration item if $config is a string,
     * and returns null if the specified configuration item does not exist.
     */
    public function config($config = null, $value = null): mixed
    {
        if (Val::isNull($config)) {
            return $this->mergeConfiguration(
                $this->_defaults ?? [],
                $this->_config ?? []
            );
        } elseif (Str::is($config)) {
            if (Val::isNull($value)) {
                // return $this->_config[$config] ?? null;
                $defaults = Arr::getPath($this->_defaults, $config, null);
                return Arr::getPath($this->_config, $config, $defaults);
            }

            $this->perform(State::CONFIGURING);
            if (!$this->is(State::READONLY)) {
                $this->_config[$config] = $value;
            }
        } elseif ((is_array($config) || $config instanceof Arr) && $this->is(State::DRAFT) && !$this->is(State::READONLY)) {
            $this->perform(State::CONFIGURING);
            $this->perform(State::BUSY);
            $values = $config instanceof Arr ? $config->val() : $config;
            $this->_config = $this->mergeConfiguration($this->_config ?? [], $values);
            $this->halt(State::BUSY);
        }

        $this->perform(Event::CONFIGURED);
        return $this;
    }

    /**
     * Merge associative configuration maps recursively while replacing list
     * values as a unit. This lets callers intentionally clear a default list.
     */
    protected function mergeConfiguration(array $base, array $overrides): array
    {
        foreach ($overrides as $key => $value) {
            if (
                is_array($value)
                && is_array($base[$key] ?? null)
                && !array_is_list($value)
                && !array_is_list($base[$key])
            ) {
                $base[$key] = $this->mergeConfiguration($base[$key], $value);
            } else {
                $base[$key] = $value;
            }
        }

        return $base;
    }

    /**
     * Add a status message or retrieve the current status message.
     *
     * @param  string|null  $message  The status message to add. If not provided, the current status message is returned.
     * @return mixed  The status message, or `null` if no message was provided.
     */
    public function status($message = null): mixed
    {
        if (Val::isNull($message)) {
            $statuses = is_array($this->_status ?? null) ? $this->_status : [];
            return $statuses === [] ? null : end($statuses);
        }
        $this->_status[] = $message;

        $this->perform(Event::MESSAGE, new Meta(info: $message));

        return null;
    }

    /**
     * Validate the storage contract required by Configurable.
     *
     * The trait delegates field() and assign() to its host's parent class.
     * Implementing IObj alone does not guarantee those parent implementations.
     */
    protected function assertConfigurableHost(): void
    {
        if (!$this instanceof IObj) {
            throw new \LogicException(
                sprintf('%s must implement %s to use %s', get_class($this), IObj::class, __TRAIT__)
            );
        }

        $parent = get_parent_class($this);
        if (!$parent || !method_exists($parent, 'field') || !method_exists($parent, 'assign')) {
            throw new \LogicException(
                sprintf('%s requires a parent class providing field() and assign().', __TRAIT__)
            );
        }

        foreach (['perform', 'is', 'halt'] as $method) {
            if (!method_exists($this, $method)) {
                throw new \LogicException(
                    sprintf('%s requires a behavioral host providing %s().', __TRAIT__, $method)
                );
            }
        }
    }

    /**
     * Get or set the value of a field.
     *
     * @param string $field
     * @param mixed|null $value
     * @return mixed|false
     */
    public function field(string $field, $value = null): mixed
    {
        $this->assertConfigurableHost();

        if (func_num_args() > 1) {
            if ($this instanceof Obj && $this->isImmutable()) {
                return parent::field($field, $value);
            }

            if (!$this->is(State::READONLY)) {
                if ($this->is(State::DRAFT)) {
                    parent::field($field, $value);
                } elseif (Arr::hasKey($this->_data, $field)) {
                    parent::field($field, $value);
                }
            }

            return $this;
        }

        return parent::field($field);
    }

    /**
     * Assign values to fields in this object.
     *
     * @param object|array $data
     * @return IObj
     * @throws \InvalidArgumentException
     */
    public function assign($data): IObj
    {
        $this->assertConfigurableHost();

        if ($this->isImmutable()) {
            return parent::assign($data);
        }

        if (is_object($data) || Arr::isAssoc($data)) {
            $this->perform(State::CHANGING);
            foreach ($data as $a => $b) {
                $this->field($a, $b);
            }
            $this->halt(State::CHANGING);
        } else {
            throw new \InvalidArgumentException("Can't import from variable type " . gettype($data));
        }

        return $this;
    }
}
