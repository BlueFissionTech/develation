<?php

namespace BlueFission\\Data;

use BlueFission\\Collections\\ICollection;

/**
 * A content-bearing object that may be backed by a persistence resource.
 *
 * IBlob owns the in-memory document buffer. Persistence is delegated to an
 * explicitly bound IGlob implementation.
 */
interface IBlob
{
    public function bind(IGlob $glob): self;

    public function isBound(): bool;

    public function contents($data = null): mixed;

    public function append($data): ICollection;

    public function read(): ICollection;

    public function write(): ICollection;
}
