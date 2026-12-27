<?php

namespace BlueFission\Data;

use BlueFission\Arr;

/**
 * Reusable mount capability for independent information sources.
 *
 * Providers implement mountItems() to expose their own representation without
 * transferring source ownership or execution policy to Space.
 */
trait IsMountable
{
    /** @var array<string, mixed> */
    protected array $_mountableOptions = [];

    public function isMountable(): bool
    {
        return true;
    }

    public function mountOptions(?array $options = null): array|static
    {
        if ($options === null) {
            return $this->_mountableOptions;
        }

        $this->_mountableOptions = $options;

        return $this;
    }

    public function mountContents(?string $path = null, array $options = []): iterable
    {
        return $this->mountItems($path, Arr::replace($this->_mountableOptions, $options));
    }

    /**
     * Provider-specific traversal. No filesystem, database, or sensor behavior
     * is imposed by this trait.
     *
     * @return iterable
     */
    abstract protected function mountItems(?string $path, array $options): iterable;
}
