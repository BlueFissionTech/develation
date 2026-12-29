<?php

namespace BlueFission\Prototypes\Contracts;

use BlueFission\Prototypes\Macro;
use BlueFission\Prototypes\Operation;

/**
 * Optional convention for objects that execute declarative Macros.
 *
 * Operation also accepts any PHP callable; implementing this interface is not
 * required for an object to serve as an executor.
 */
interface Executor
{
    public function execute(
        Macro $macro,
        array $arguments = [],
        array $context = [],
        ?Operation $operation = null
    ): mixed;
}
