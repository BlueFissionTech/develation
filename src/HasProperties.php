<?php

namespace BlueFission;

use BlueFission\IVal;
use BlueFission\Val;
use BlueFission\Arr;
use BlueFission\ValFactory as Factory;

use BlueFission\Behavioral\Behaviors\Event;
use BlueFission\Behavioral\Behaviors\Meta;
use BlueFission\Behavioral\Behaviors\State;

/**
 * HasProperties
 *
 * Dynamic property substrate backed by Arr and optional IVal field typing.
 *
 * The consuming class supplies storage fields and the behavioral event methods
 * used by this trait; initialization is deliberately orchestrated by that host.
 */
trait HasProperties
{
    /**
     * Whether property storage has been initialized.
     */
    protected bool $_propertiesInitialized = false;

    /**
     * Initialize the property storage after the host has established its runtime capabilities.
     *
     * The consuming class must provide the property fields and behavioral methods used here.
     */
    protected function initializeProperties(): void
    {
        $firstInitialization = !$this->_propertiesInitialized;

        if ( !Val::is($this->_types) ) {
            $this->_types = [];
        } elseif ( Arr::is($this->_types) ) {
            $this->_types = Arr::use()();
        }

        $declaredNullableFields = [];
        if ( is_array($this->_data) ) {
            foreach ( $this->_types as $field => $type ) {
                if ( array_key_exists($field, $this->_data) && $this->_data[$field] === null ) {
                    $declaredNullableFields[$field] = true;
                    $this->_nullableFields[$field] = true;
                }
            }
        }

        if ( !Val::is($this->_data) ) {
            $this->_data = new Arr();
        } elseif ( Arr::is($this->_data) ) {
            $this->_data = Arr::use();
        }

        foreach ( $this->_types as $field=>$type ) {
            $existing = $this->_data[$field] ?? null;

            // Property initialization is incremental: parent constructors may
            // have initialized the shared store before a child adds its fields.
            if ($existing instanceof IVal) {
                continue;
            }

            $item = Factory::make($type, $existing);
            if ( isset($declaredNullableFields[$field]) ) {
                $item->clear();
                $item->clearSnapshot()->snapshot();
            }

            $this->_data[$field] = $item;
            $this->_data->echo($item, [Event::CHANGE]);
        }

        // Set boolean transformations flags once members are set
        $this->_immutable = Flag::make($this->_immutable)->val();
        $this->_lockDataType = Flag::make($this->_lockDataType)->val();
        
        if ( !Val::is($this->_type) || empty($this->_type)) {
            $this->_type = get_class( $this );
        }

        if ($firstInitialization) {
            $this->echo($this->_data, [Event::CHANGE]);
        }

        if ($firstInitialization) {
            $this->_propertiesInitialized = true;
            $this->trigger(Event::INITIALIZED, new Meta(
                when: Event::INITIALIZED,
                info: 'Property storage initialized.',
                data: [
                    'capability' => 'properties',
                    'stage' => 'initialized',
                    'operation' => 'initialize',
                ],
                src: $this
            ));
        }
    }

    /**
     * Sets one of the object fields by name
     * 
     * @param string $field
     * @param mixed|null $value
     * @return mixed|null
     */
    public function field(string $field, $value = null): mixed
    {
        if ( func_num_args() > 1 ) {
			if ( $this->_immutable ) {
                $this->trigger(Event::EXCEPTION);
                throw new \Exception("Cannot modify field: object is immutable");
            }
			
            if ( $this->_lockDataType
                && isset( $this->_data[$field] )
                && $this->_data[$field] instanceof IVal ) {
                if ( $this->_data[$field]->isValid($value)
                    || ($value === null && isset($this->_nullableFields[$field])) ) {
                    if ( Val::isNull($value) ) {
                        $this->_data[$field]->clear();
                    } else {
                        $this->_data[$field]->val($value);
                    }
                } else {
                    $this->trigger(Event::EXCEPTION);
                    throw new \Exception("Invalid value for field $field");
                }
            } elseif (isset( $this->_data[$field] )
                && $this->_data[$field] instanceof IVal
                && ($this->_data[$field]->isValid($value)
                    || ($value === null && isset($this->_nullableFields[$field]))) ) {
                if ( Val::isNull($value) ) {
                    $this->_data[$field]->clear();
                } else {
                    $this->_data[$field]->val($value);
                }
            } else {
                $this->_data[$field] = $value;
            }

            return $this;
        } else {
            $value = $this->_data[$field] ?? null;
            if ( $value instanceof IVal ) {
                $value = $this->_exposeValueObject
                    ? ($this->_immutable ? $value->copy() : $value)
                    : $value->val();
            }
        }
        return $value;
    }

    protected function addField($name, $default = null, $type = null): IObj
    {
        if (!isset($this->_data[$name])) {
            $this->_data[$name] = $default;

            if (Val::is($type)) {
                $this->_types[$name] = $type;
            }
        } else {
            $this->trigger(Event::EXCEPTION, new Meta(
                when: Event::EXCEPTION,
                info: 'Cannot add field: field name already exists.',
                data: [$this->_data->keys(), $name],
                src: $this
            ));
            throw new \Exception("Cannot add field: field name already exists.");
        }

        return $this;
    }

    protected function updateField($name, $type): IObj
    {
        if (isset($this->_data[$name])) {
            $this->_types[$name] = $type;
        } else {
            $this->trigger(Event::EXCEPTION, new Meta(
                when: Event::EXCEPTION,
                info: 'Cannot update field: field name doesn\'t exists.',
                data: [$this->_data->keys(), $name],
                src: $this
            ));
            throw new \Exception("Cannot update field: field name doesn\'t exists.");
        }

        return $this;
    }

    protected function addOrUpdateField($name, $default = null, $type = null): IObj
    {
        if (!isset($this->_data[$name])) {
            return $this->addField($name, $default, $type);
        } else {
            return $this->updateField($name, $type);
        }
    }

    /**
     * add field constraints to the object members
     * @param  callable $callable a function to run on the value before setting
     * @return IObj
     */
    public function constraint( callable $callable ): IObj
    {
        if ( $this->_immutable ) {
            $this->trigger(Event::EXCEPTION, new Meta(
                when: Event::EXCEPTION,
                info: 'Cannot constrain: object is immutable',
                src: $this
            ));
            throw new \Exception("Cannot constrain: object is immutable");
        }

        $this->_data->constraint( $callable );

        return $this;
    }

    /**
     * Sets whether the value object should be returned as the value or the object
     * 
     * @param  bool $expose
     * @return IObj
     */
    public function exposeValueObject( bool $expose = true ): IObj
    {
        $this->_exposeValueObject = $expose;

        return $this;
    }

	/**
     * Gets the immutability state of the object.
     * 
     * @return bool
     */
    public function isImmutable(): bool
    {
        return $this->_immutable;
    }

    /**
     * clear all the data of the object
     * @return IObj
     */
    public function clear(): IObj
    {
        if ( $this->_immutable ) {
            $this->trigger(Event::EXCEPTION);
            throw new \Exception("Cannot clear: object is immutable");
        }
		
        foreach ( $this->_data as $key => &$value ) {
            if ( $value instanceof IVal ) {
                $value->clear();
            } else {
                $value = null;
                $this->_data[$key] = $value;
            }
        };

        $this->trigger(Event::CLEAR_DATA);
        return $this;
    }

    /**
     * Return the underlying data payload, unwrapping IVal-backed storage.
     *
     * @return mixed
     */
    public function data(): mixed
    {
        if ($this->_immutable) {
            return Arr::make($this->toArray());
        }

        if ($this->_data instanceof IVal) {
            return $this->_data->val();
        }

        return $this->_data ?? [];
    }

    /**
     * Assign values to fields in this object.
     *
     * @param  object|array  $data  The data to import into this object.
     * @return IObj
     * @throws InvalidArgumentException  If the data is not an object or associative array.
     */
    public function assign( $data ): IObj
    {		
        if ( $this->_immutable ) {
            $this->trigger(Event::EXCEPTION);
            throw new \Exception("Cannot assign: object is immutable");
        }

        if ( is_object( $data ) || Arr::isAssoc( $data ) ) {
            $this->dispatch( State::BUSY );
            foreach ( $data as $a=>$b ) {
                $this->field($a, $b);
            }
            $this->halt( State::BUSY );
        }
        else
            throw new \InvalidArgumentException( "Can't import from variable type " . gettype($data) );

        return $this;
    }

    /**
     * Expose field-backed values or public methods through dynamic dispatch.
     *
     * @param string $method
     * @param array $args
     * @return mixed
     */
    public function __call( $method, $args )
    {
        if (in_array(strtolower($method), ['__construct', '__destruct'], true)) {
            $this->trigger(Event::EXCEPTION);
            
            throw new \BadMethodCallException(
                sprintf('Cannot dynamically invoke lifecycle method %s.', $method)
            );
        }

        if (method_exists($this, $method)) {
            if (!(new \ReflectionMethod($this, $method))->isPublic()) {
                throw new \BadMethodCallException(
                    sprintf('Cannot dynamically invoke non-public method %s.', $method)
                );
            }

            $this->trigger(Event::ACTION_PERFORMED);

            return call_user_func_array([$this, $method], $args);
        }elseif ( Arr::hasKey($this->_data, $method) ) {
            $output = call_user_func_array(function() use ( $method ) {
                return $this->_data[$method];
            }, $args);

            if ($this->_immutable && $output instanceof IVal) {
                $output = $output->copy();
            }
            
            $this->trigger(Event::ACTION_PERFORMED);

            return $output;
        } else {
            $this->trigger([Event::ACTION_FAILED, Event::EXCEPTION]);
            throw new \Exception("Method $method does not exist");
        }
    }
    
    /**
     * @param string $field
     * @return mixed|null
     */
    public function __get($field): mixed
    {
        return $this->field($field);
    }

    /**
     * @param string $field
     * @param mixed $value
     *
     * @return void
     */
    public function __set($field, $value): void
    {
        $this->field($field, $value);
    }

    /**
     * @param string $field
     * @return bool
     */
    public function __isset( $field ): bool
    {
        return isset ( $this->_data[$field] );
    }

    /**
     * @param string $field
     * @return void
     */
    public function __unset( $field ): void
    {
        if ( $this->_immutable ) {
            $this->trigger(Event::EXCEPTION);
            throw new \Exception("Cannot unset field: object is immutable");
        }

        unset ( $this->_data[$field] );
    }

    /**
     * Serialize value state only; runtime behavior handlers are rebuilt on restore.
     * Native unserialize must only be used with trusted payloads.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        return [
            'version' => 1,
            'data' => $this->toArray(),
            'types' => $this->_types,
            'type' => $this->_type,
            'exposeValueObject' => $this->_exposeValueObject,
            'lockDataType' => $this->_lockDataType,
            'immutable' => $this->_immutable,
            'nullableFields' => $this->_nullableFields,
        ];
    }

    /**
     * Restore a trusted native serialization snapshot and rebuild runtime hooks.
     * Legacy __sleep payloads are accepted when their stored data is serializable.
     *
     * @param array<string, mixed> $data
     */
    public function __unserialize(array $data): void
    {
        if (array_key_exists('version', $data)) {
            if ($data['version'] !== 1 || !is_array($data['data'] ?? null)) {
                throw new \UnexpectedValueException('Unsupported Obj serialization payload');
            }

            $values = $data['data'];
            $this->_types = is_array($data['types'] ?? null) ? $data['types'] : [];
            $this->_type = is_string($data['type'] ?? null) ? $data['type'] : '';
            $this->_exposeValueObject = (bool)($data['exposeValueObject'] ?? false);
            $this->_lockDataType = (bool)($data['lockDataType'] ?? false);
            $immutable = (bool)($data['immutable'] ?? false);
            $this->_nullableFields = is_array($data['nullableFields'] ?? null) ? $data['nullableFields'] : [];
        } else {
            // Previous releases serialized the protected property names with
            // their leading underscores. Also accept the short-lived unprefixed
            // payload shape introduced during this refactor.
            $values = $data['_data'] ?? $data['data'] ?? [];

            if ($values instanceof Arr) {
                $values = $values->toArray();
            }

            if (is_array($values)) {
                foreach ($values as $field => $value) {
                    if ($value instanceof IVal) {
                        $values[$field] = $value->val();
                    }
                }
            }

            if (!is_array($values)) {
                throw new \UnexpectedValueException('Invalid legacy Obj serialization payload');
            }

            $this->_types = is_array($data['types'] ?? null) ? $data['types'] : $this->_types;
            $this->_type = is_string($data['type'] ?? null) ? $data['type'] : $this->_type;
            $this->_exposeValueObject = (bool)($data['exposeValueObject'] ?? false);
            $this->_lockDataType = (bool)($data['lockDataType'] ?? false);
            $immutable = (bool)($data['immutable'] ?? false);
            $this->_nullableFields = [];
        }

        // Rebuild runtime handlers without invoking the host constructor.
        // Calling __construct() here would replace restored configuration and
        // other constructor-defined state with defaults.
        $this->_immutable = false;
        $this->_data = $values;
        $this->initializeBehaves();
        $this->initializeProperties();
        $this->_immutable = $immutable;
    }

    /**
     * @return string
     */
    public function __toString(): string
    {
        return $this->_type;
    }  

    /**
     * Convert the object data into an array
     * 
     * @return array The object data as an array
     */
    public function toArray(): array
    {
        $array = $this->_data->toArray();
        foreach ( $array as $key => $value ) {
            if ( $value instanceof IVal ) {
                $array[$key] = $value->val();
            }
        }
        return $array;
    }

    /**
     * Convert the object data into a JSON string
     * 
     * @return string The object data as a JSON string
     */
    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * Serialize the object data
     * 
     * @return string The serialized object data
     */
    public function serialize(): string
    {
        return serialize($this->_data);
    }

    /**
     * Unserialize the object data
     * 
     * @param string $data The serialized object data
     * @return void
     */
    public function unserialize($data): void
    {
        if ( $this->_immutable ) {
            $this->trigger(Event::EXCEPTION);
            throw new \Exception("Cannot unserialize: object is immutable");
        }

        $this->_data = unserialize($data);
    }
}
