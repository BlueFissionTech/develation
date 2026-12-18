<?php

namespace BlueFission;

use BlueFission\Behavioral\IDispatcher;
use BlueFission\Behavioral\IBehavioral;

/**
 * Obj
 *
 * Base DevElation Dynamic Object Class
 */
class Obj implements IObj, IDispatcher, IBehavioral
{
    use HasProperties;
}