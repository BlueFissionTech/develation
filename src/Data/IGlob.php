<?php

namespace BlueFission\\Data;

use BlueFission\\IObj;

/**
 * A generic persistence/resource boundary for content-bearing objects.
 *
 * IGlob deliberately does not prescribe a filesystem implementation. A
 * filesystem-backed implementation may expose a path, while other
 * implementations may resolve the resource through a different mechanism.
 */
interface IGlob extends IData
{
    /** Replace the resource with the supplied bytes without transformation. */
    public function replace(string $contents): IObj;

    /** Append the supplied bytes to the resource. */
    public function append(string $contents): IObj;

    /** Append only when the supplied content is not already present. */
    public function appendOnce(string $contents): IObj;

    /** Acquire a resource lock. */
    public function lock(): IObj;

    /** Release a resource lock. */
    public function unlock(): IObj;

    /** Report whether this resource is currently locked. */
    public function isLocked(): bool;
}
