<?php

namespace BlueFission\Prototypes\Contracts;

use BlueFission\Prototypes\Resolution;

interface Resolver
{
    public function resolve(mixed $subject, array $context = []): Resolution;
}
