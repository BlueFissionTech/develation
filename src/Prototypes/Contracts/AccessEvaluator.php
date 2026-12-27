<?php

namespace BlueFission\\Prototypes\\Contracts;

use BlueFission\\Prototypes\\Access\\AccessContext;
use BlueFission\\Prototypes\\Access\\AccessDecision;

/**
 * Evaluates a contextual access request and returns an inspectable decision.
 *
 * Implementations own policy and evidence interpretation. This contract
 * deliberately does not prescribe a universal authorization algorithm.
 */
interface AccessEvaluator
{
    public function evaluate(AccessContext $context): AccessDecision;
}
