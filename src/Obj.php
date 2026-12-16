<?php

namespace BlueFission;

/**
 * Obj
 *
 * Base DevElation Dynamic Object Class
 */
class Obj implements IObj, IDispatcher, IBehavioral
{
    use HasProperties;
}