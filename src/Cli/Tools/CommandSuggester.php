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
        $normalized = $this->normalize($input);
        $match = $this->matchingCommand($normalized);

        if ($match === null || strlen($match) <= strlen($normalized)) {
            return '';
        }

        $suffix = substr($match, strlen($normalized));

        return preg_match('/\\s$/', $input) ? ltrim($suffix) : $suffix;
    }

    public function complete(string $input): string
    {
        $normalized = $this->normalize($input);
        $match = $this->matchingCommand($normalized);

        if ($match === null) {
            return $input;
        }

        if (trim($input) === $match && preg_match('/\\s$/', $input)) {
            return $input;
        }

        return $match . ' ';
    }

    protected function matchingCommand(string $input): ?string
    {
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

    protected function normalize(string $input): string
    {
        return trim(preg_replace('/\\s+/', ' ', $input) ?? '');
    }
}
