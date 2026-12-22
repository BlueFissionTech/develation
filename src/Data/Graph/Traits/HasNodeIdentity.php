<?php

namespace BlueFission\Data\Graph\Traits;

/**
 * HasNodeIdentity
 *
 * Supplies the stable name accessors used by graph nodes. The backing
 * identifier remains owned by the consuming object's data model.
 */
trait HasNodeIdentity
{
    public function name(): string
    {
        return (string) $this->id;
    }

    public function getName(): string
    {
        return $this->name();
    }
}
