<?php

namespace BlueFission\Cli\Tools;

/**
 * Provides prompt hints and command completion from a consumer-owned registry.
 */
class CommandSuggester implements IPromptHinter, IPromptCompleter
{
    public function __construct(protected CommandRegistry $registry)
    {
    }

    public function hint(string $input): string
    {
        $match = $this->matchingCommand($input);

        if ($match === null || strlen($match) <= strlen($input)) {
            return '';
        }

        return substr($match, strlen($input));
    }

    public function complete(string $input): string
    {
        $match = $this->matchingCommand($input);

        if ($match === null || $match === $input) {
            return $input;
        }

        return $match . ' ';
    }

    protected function matchingCommand(string $input): ?string
    {
        $input = trim(preg_replace('/\s+/', ' ', $input) ?? '');

        if ($input === '') {
            return null;
        }

        $matches = [];

        foreach (array_keys($this->registry->all()) as $command) {
            if (str_starts_with(strtolower($command), strtolower($input))) {
                $matches[] = $command;
            }
        }

        return count($matches) === 1 ? $matches[0] : null;
    }
}
