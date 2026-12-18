<?php

namespace BlueFission\Cli\Input\Support;

interface IInputSource
{
    public function read(): ?string;

    public function hasMore(): bool;
}
