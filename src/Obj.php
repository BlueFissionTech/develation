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

    /**
     * @var array<string, mixed> initial values for the object unless otherwise passed through $data
     */
    private array $initial = [];

    public function __construct(
        protected Arr|array $data = [],
        protected array $types = [],
        protected string $type = '',
        protected bool $exposeValueObject = false,
        protected bool $lockDataType = false,
        protected bool $immutable = false,
        protected array $nullableFields = [],
    ) {
        $this->initializeBehavioralRuntime();
        $this->initializeProperties();
    }
}
