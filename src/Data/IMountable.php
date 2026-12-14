<?php

namespace BlueFission\Data;

/**
 * Contract for IData providers that can expose contents to a Space.
 */
interface IMountable
{
    public function isMountable(): bool;

    public function mountOptions(?array $options = null);

    public function mountContents(?string $path = null, array $options = []): iterable;
}
