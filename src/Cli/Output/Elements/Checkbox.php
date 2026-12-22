<?php

namespace BlueFission\Cli\Output\Elements;

/**
 * A single checkbox option.
 *
 * Checkbox state is local to this control; grouping and input handling belong
 * to the consuming application.
 */
class Checkbox extends SelectionControl
{
    protected function selectionType(): string
    {
        return 'checkbox';
    }
}
