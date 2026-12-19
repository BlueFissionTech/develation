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
    /** @var array<string, mixed> Declared field types used by HasProperties. */
    protected $_types = [];

    use HasProperties;

    use Behaves {
        Behaves::__construct as private initializeBehavioralRuntime;
    }

    public function __construct(
        protected Arr|array $_data = [],
        protected string $_type = '',
        protected bool $_exposeValueObject = false,
        protected bool $_lockDataType = false,
        protected bool $_immutable = false,
        protected array $_nullableFields = [],
    ) {
        $this->initializeBehavioralRuntime();
        $this->initializeProperties();
    }
}
