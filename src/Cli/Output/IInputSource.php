<?php

namespace BlueFission\Cli\Output\Support;

interface IInputSource
{
    public function read(): ?string;

    public function hasMore(): bool;
}
