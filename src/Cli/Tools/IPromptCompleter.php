<?php

namespace BlueFission\Cli\Tools;

interface IPromptCompleter
{
    public function complete(string $input): string;
}
