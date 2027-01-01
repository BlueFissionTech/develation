<?php

namespace BlueFission\Semantics\Attributes;

use Attribute;
use InvalidArgumentException;
use BlueFission\Semantics\Predicate as PredicateVocabulary;

/**
 * Declares the semantic predicate represented by a method.
 *
 * Predicate attributes are descriptive dispatch metadata. Reflection-based
 * resolvers may match the token and inspect the method signature before
 * invoking it; this attribute does not invoke or register the method.
 */
#[Attribute(Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final class Predicate
{
    public readonly string $predicate;

    public function __construct(string $predicate)
    {
        $predicate = trim($predicate);
        if (!PredicateVocabulary::isKnown($predicate)) {
            throw new InvalidArgumentException("Unknown semantic predicate: {$predicate}");
        }

        $this->predicate = $predicate;
    }
}
