<?php

namespace BlueFission\Semantics\Attributes;

use Attribute;
use InvalidArgumentException;
use BlueFission\Semantics\Classification;

/**
 * Declares a semantic prototype classification on a class, trait, method, or property.
 *
 * Classification values use the canonical Semantics vocabulary by default,
 * while allowing consumer-defined taxonomy terms. The attribute is metadata:
 * it does not change the target's behavior or register it automatically.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::TARGET_PROPERTY | Attribute::IS_REPEATABLE)]
final class Prototype
{
    public readonly string $classification;

    public function __construct(string $classification)
    {
        $classification = trim($classification);
        if ($classification === '') {
            throw new InvalidArgumentException('A prototype classification cannot be empty.');
        }

        $this->classification = $classification;
    }

    public function isCanonical(): bool
    {
        return Classification::isKnown($this->classification);
    }
}
