<?php

namespace BlueFission\Cli\Output\Elements;

/**
 * A single radio option.
 *
 * A Radio does not enforce exclusivity across other Radio instances. The
 * consuming application owns group selection and coordination.
 */
class Radio extends SelectionControl
{
    protected function selectionType(): string
    {
        return 'radio';
    }
}
