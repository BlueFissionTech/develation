<?php

namespace BlueFission\Cli\Tools;

interface IPromptHinter
{
    public function hint(string $input): string;
}