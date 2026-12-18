<?php

namespace BlueFission\Cli\Output;

interface IRenderable
{
    public function render(): string;
}
