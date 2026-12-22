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

trait Configurable
{
    protected $_config;
    protected $_status;

    public function initializeConfigurable($config = null): static
    {
        if (!is_array($this->_config ?? null)) {
            $this->_config = [];
        }

        if (!isset($this->_defaults)) {
            $this->_defaults = $this->_config;
        }

        if (!is_array($this->_status ?? null)) {
            $this->_status = [];
        }

        $this->config($config);
        $this->dispatch(State::NORMAL);

        return $this;
    }

    /**
     * Return effective configuration, or apply explicit overrides.
     *
     * @param string|array|Arr|null $config
     * @param mixed|null $value
     * @return mixed
     */
    public function config($config = null, $value = null): mixed
    {
        if (Val::isNull($config)) {
            return $this->mergeConfiguration(
                $this->_defaults ?? [],
                $this->_config ?? []
            );
        }

        if (Str::is($config)) {
            if (func_num_args() < 2 || Val::isNull($value)) {
                $defaults = Arr::getPath($this->_defaults ?? [], $config, null);
                return Arr::getPath($this->_config ?? [], $config, $defaults);
            }

            $this->perform(State::CONFIGURING);
            if (!$this->is(State::READONLY)) {
                $this->_config[$config] = $value;
            }
        } elseif ((is_array($config) || $config instanceof Arr) && !$this->is(State::READONLY)) {
            $values = $config instanceof Arr ? $config->val() : $config;

            $this->perform(State::CONFIGURING);
            $this->perform(State::BUSY);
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

    public function status($message = null): mixed
    {
        if (Val::isNull($message)) {
            return end($this->_status);
        }

        $this->_status[] = $message;
        $this->perform(Event::MESSAGE, new Meta(info: $message));

        return null;
    }

    public function field(string $field, $value = null): mixed
    {
        if (!$this instanceof IObj) {
            throw new \LogicException(sprintf(
                '%s must implement %s to use %s',
                get_class($this),
                IObj::class,
                __TRAIT__
            ));
        }

        if (func_num_args() > 1) {
            if ($this instanceof Obj && $this->isImmutable()) {
                return parent::field($field, $value);
            }

            if (!$this->is(State::READONLY)) {
                if ($this->is(State::DRAFT) || Arr::hasKey($this->_data, $field)) {
                    parent::field($field, $value);
                }
            }

            return $this;
        }

        return parent::field($field);
    }

    public function assign($data): IObj
    {
        if (!$this instanceof IObj) {
            throw new \LogicException(sprintf(
                '%s must implement %s to use %s',
                get_class($this),
                IObj::class,
                __TRAIT__
            ));
        }

        if ($this->isImmutable()) {
            return parent::assign($data);
        }

        if (is_object($data) || Arr::isAssoc($data)) {
            $this->perform(State::CHANGING);
            foreach ($data as $key => $value) {
                $this->field($key, $value);
            }
            $this->halt(State::CHANGING);
        } else {
            throw new \InvalidArgumentException("Can't import from variable type " . gettype($data));
        }

        return $this;
    }
}
