<?php

namespace BlueFission;

use BlueFission\Arr;
use BlueFission\Behavioral\Behaves;
use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\IBehavioral;

/**
 * Obj
 *
 * Base DevElation Dynamic Object Class.
 *
 * Obj explicitly composes the property and behavioral substrates. Keeping their
 * initialization here prevents a capability trait's constructor from silently
 * bypassing property initialization.
 */
class Obj implements IObj, IDispatcher, IBehavioral
{
    use HasProperties;

    use Behaves {
        Behaves::__construct as private initializeBehavioralRuntime;
    }

    protected Arr|array $_data = [];
    protected array $_types = [];
    protected string $_type = '';
    protected bool $_exposeValueObject = false;
    protected bool $_lockDataType = false;
    protected bool $_immutable = false;
    protected array $_nullableFields = [];

    /**
     * @var array<string, mixed> initial values for the object unless otherwise passed through $data
     */
    private array $initial = [];

    public function __construct(
        Arr|array $data = [],
        array $types = [],
        string $type = '',
        bool $exposeValueObject = false,
        bool $lockDataType = false,
        bool $immutable = false,
        array $nullableFields = [],
    ) {
        $this->_data = $data;
        $this->_types = $types;
        $this->_type = $type;
        $this->_exposeValueObject = $exposeValueObject;
        $this->_lockDataType = $lockDataType;
        $this->_immutable = $immutable;
        $this->_nullableFields = $nullableFields;

        $this->initializeBehavioralRuntime();
        $this->initializeProperties();
    }
}
